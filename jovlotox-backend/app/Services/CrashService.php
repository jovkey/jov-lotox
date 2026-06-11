<?php

namespace App\Services;

use App\Models\CrashBet;
use App\Models\CrashGame;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CrashService
{
    // House edge: 20 % of rounds crash instantly at 1.00×
    const INSTANT_CRASH_PROBABILITY = 0.20;

    // Anti-bankruptcy: force crash when payout exposure >= 95 % of the redistribution pool
    const BANKRUPTCY_THRESHOLD = 0.95;

    // Minimum / maximum bet in FCFA
    const MIN_BET = 100;
    const MAX_BET = 50_000;

    // ─── Round generation ─────────────────────────────────────────────────────

    /**
     * Generate a provably-fair crash point.
     *
     * Algorithm:
     *   seed = SHA256(APP_KEY + microtime + random_bytes(8))
     *   e    = hexdec(seed[0..7]) / 0xFFFFFFFF  → float in [0, 1)
     *   if e < 0.20  → crash at 1.00 (house wins)
     *   else         → crashPoint = 1.0 / (1.0 - ((e - 0.20) / 0.80 * 0.998))
     *                  clamped to [1.00, 500.00]
     */
    public static function generateCrashPoint(): array
    {
        $seed = hash('sha256', config('app.key') . microtime() . bin2hex(random_bytes(8)));
        $e    = hexdec(substr($seed, 0, 8)) / 0xFFFFFFFF;

        if ($e < self::INSTANT_CRASH_PROBABILITY) {
            $crashPoint = 1.00;
        } else {
            $normalized = ($e - self::INSTANT_CRASH_PROBABILITY) / (1 - self::INSTANT_CRASH_PROBABILITY);
            $raw        = 1.0 / (1.0 - $normalized * 0.998);
            $crashPoint = min(500.0, max(1.00, round($raw, 2)));
        }

        return [
            'crash_point' => $crashPoint,
            'seed'        => $seed,
            'seed_hash'   => hash('sha256', $seed), // revealed before round starts
        ];
    }

    // ─── Round lifecycle ──────────────────────────────────────────────────────

    /**
     * Create (or return) the current "waiting" or "running" round.
     * If none exists, create a new one in "waiting" state.
     */
    public function getOrCreateCurrent(): CrashGame
    {
        $game = CrashGame::whereIn('status', ['waiting', 'running'])->latest()->first();

        if (! $game) {
            $data = self::generateCrashPoint();
            $game = CrashGame::create([
                'code'                => CrashGame::nextCode(),
                'status'              => 'waiting',
                'crash_point'         => $data['crash_point'],
                'seed'                => $data['seed'],
                'seed_hash'           => $data['seed_hash'],
                'current_multiplier'  => 1.00,
                'redistribution_pool' => $this->getRedistributionPool(),
            ]);
        }

        return $game;
    }

    /**
     * Start the round: set status = running, record started_at.
     */
    public function startRound(CrashGame $game): void
    {
        $game->update([
            'status'     => 'running',
            'started_at' => now(),
        ]);
    }

    /**
     * Tick: update current_multiplier based on elapsed time.
     * Returns true if the round should crash now.
     */
    public function tick(CrashGame $game): bool
    {
        if ($game->status !== 'running') {
            return false;
        }

        $elapsed    = now()->diffInSeconds($game->started_at, true) + now()->diffInMilliseconds($game->started_at, true) / 1000;
        $multiplier = CrashGame::computeMultiplier($elapsed);

        $game->update(['current_multiplier' => $multiplier]);

        // Natural crash
        if ($multiplier >= $game->crash_point) {
            return true;
        }

        // Anti-bankruptcy check
        if ($this->shouldCrashNow($game, $multiplier)) {
            return true;
        }

        // Auto-cashout processing
        $this->processAutoCashouts($game, $multiplier);

        return false;
    }

    /**
     * Anti-bankruptcy algorithm:
     * if (sum of active bets × current multiplier) >= redistributionPool × 0.95 → force crash
     */
    public function shouldCrashNow(CrashGame $game, float $multiplier): bool
    {
        if ($game->redistribution_pool <= 0) {
            return false;
        }

        $activeBetsTotal = $game->activeBets()->sum('amount');
        $exposure        = $activeBetsTotal * $multiplier;

        return $exposure >= ($game->redistribution_pool * self::BANKRUPTCY_THRESHOLD);
    }

    /**
     * Execute crash: mark all active bets as lost, record payout totals.
     */
    public function executeCrash(CrashGame $game): void
    {
        DB::transaction(function () use ($game) {
            $game->bets()->where('status', 'active')->update(['status' => 'lost', 'payout' => 0]);

            $totalPayout = $game->bets()->where('status', 'won')->sum('payout');

            $game->update([
                'status'             => 'crashed',
                'current_multiplier' => $game->crash_point,
                'total_payout'       => $totalPayout,
                'crashed_at'         => now(),
            ]);
        });
    }

    // ─── Betting ──────────────────────────────────────────────────────────────

    /**
     * Place a bet on the current waiting round.
     */
    public function placeBet(User $user, float $amount, ?float $autoCashout = null): array
    {
        if ($amount < self::MIN_BET || $amount > self::MAX_BET) {
            return ['error' => "Mise entre " . self::MIN_BET . " et " . self::MAX_BET . " FCFA"];
        }

        $game = CrashGame::where('status', 'waiting')->latest()->first();

        if (! $game) {
            return ['error' => 'Aucune partie en attente. Attendez le prochain round.'];
        }

        // Check existing bet
        if ($game->bets()->where('user_id', $user->id)->exists()) {
            return ['error' => 'Tu as déjà misé sur ce round.'];
        }

        // Deduct wallet
        $wallet = $user->wallet;
        if (! $wallet || $wallet->balance < $amount) {
            return ['error' => 'Solde insuffisant.'];
        }

        DB::transaction(function () use ($user, $game, $amount, $autoCashout, $wallet) {
            $wallet->decrement('balance', $amount);

            CrashBet::create([
                'crash_game_id' => $game->id,
                'user_id'       => $user->id,
                'amount'        => $amount,
                'auto_cashout'  => $autoCashout,
                'status'        => 'active',
            ]);

            $game->increment('total_bet_amount', $amount);
        });

        return ['success' => true, 'game_code' => $game->code];
    }

    /**
     * Manual cashout during a running round.
     */
    public function cashout(User $user): array
    {
        $game = CrashGame::where('status', 'running')->latest()->first();

        if (! $game) {
            return ['error' => 'Aucune partie en cours.'];
        }

        $bet = $game->bets()->where('user_id', $user->id)->where('status', 'active')->first();

        if (! $bet) {
            return ['error' => 'Pas de mise active sur ce round.'];
        }

        $multiplier = $game->current_multiplier;
        $payout     = round($bet->amount * $multiplier, 2);

        DB::transaction(function () use ($bet, $user, $multiplier, $payout) {
            $bet->update([
                'status'             => 'won',
                'cashout_multiplier' => $multiplier,
                'payout'             => $payout,
            ]);
            $user->wallet->increment('balance', $payout);
        });

        return ['success' => true, 'multiplier' => $multiplier, 'payout' => $payout];
    }

    // ─── Internal helpers ─────────────────────────────────────────────────────

    protected function processAutoCashouts(CrashGame $game, float $multiplier): void
    {
        $bets = $game->activeBets()
            ->whereNotNull('auto_cashout')
            ->where('auto_cashout', '<=', $multiplier)
            ->with('user.wallet')
            ->get();

        foreach ($bets as $bet) {
            $payout = round($bet->amount * $multiplier, 2);

            DB::transaction(function () use ($bet, $multiplier, $payout) {
                $bet->update([
                    'status'             => 'won',
                    'cashout_multiplier' => $multiplier,
                    'payout'             => $payout,
                ]);
                $bet->user->wallet->increment('balance', $payout);
            });
        }
    }

    /**
     * 25 % of today's loterie draw jackpot feeds the redistribution pool.
     */
    protected function getRedistributionPool(): float
    {
        // Import Draw model dynamically to avoid circular deps
        return \App\Models\Draw::whereDate('draw_date', today())
            ->value('jackpot') * 0.25 ?? 500_000;
    }

    // ─── State ────────────────────────────────────────────────────────────────

    public function getRoundState(CrashGame $game, ?User $user = null): array
    {
        $activeBetsCount = $game->bets()->count();

        // Seconds until betting closes (waiting rounds don't have a hard deadline in DB;
        // we expose a fixed 15-second window counted from creation)
        $bettingEndsIn = 0;
        if ($game->status === 'waiting' && $game->created_at) {
            $elapsed       = now()->diffInSeconds($game->created_at, false);
            $bettingEndsIn = max(0, 15 - $elapsed);
        }

        $state = [
            'code'               => $game->code,
            'status'             => $game->status,
            'current_multiplier' => $game->current_multiplier,
            'seed_hash'          => $game->seed_hash,
            'betting_ends_in'    => (int) $bettingEndsIn,
            'players_count'      => $activeBetsCount,
            // Reveal seed + crash point only after crash
            'crash_point'        => $game->status === 'crashed' ? $game->crash_point : null,
            'seed'               => $game->status === 'crashed' ? $game->seed : null,
            'started_at'         => $game->started_at,
            'crashed_at'         => $game->crashed_at,
            'server_time'        => now()->toIso8601String(),
        ];

        if ($user) {
            $bet = $game->bets()->where('user_id', $user->id)->first();
            if ($bet) {
                $currentValue = $bet->status === 'active'
                    ? round($bet->amount * $game->current_multiplier, 0)
                    : $bet->payout;

                $state['my_bet'] = [
                    'amount_fcfa'        => $bet->amount,
                    'current_value_fcfa' => $currentValue,
                    'status'             => $bet->status,      // active | won | lost
                    'cashout_multiplier' => $bet->cashout_multiplier,
                    'payout_fcfa'        => $bet->payout,
                    'auto_cashout'       => $bet->auto_cashout,
                ];
            } else {
                $state['my_bet'] = null;
            }
        }

        return $state;
    }
}
