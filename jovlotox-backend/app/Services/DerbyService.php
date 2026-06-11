<?php

namespace App\Services;

use App\Models\DerbyBet;
use App\Models\DerbyRace;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DerbyService
{
    // Betting window in seconds
    const BETTING_WINDOW_SECONDS = 60;

    // House take: platform keeps 20 %, pays out 80 %
    const PAYOUT_RATIO = 0.80;

    // Odds limits
    const MIN_ODDS = 1.10;
    const MAX_ODDS = 50.0;

    // Min / max bet in FCFA
    const MIN_BET = 100;
    const MAX_BET = 50_000;

    // ─── Race lifecycle ───────────────────────────────────────────────────────

    /**
     * Get or create the current race in 'betting' state.
     */
    public function getOrCreateCurrent(): DerbyRace
    {
        $race = DerbyRace::whereIn('status', ['betting', 'running'])->latest()->first();

        if (! $race) {
            $race = DerbyRace::create([
                'code'               => DerbyRace::nextCode(),
                'status'             => 'betting',
                'betting_ends_at'    => now()->addSeconds(self::BETTING_WINDOW_SECONDS),
                'redistribution_pool'=> $this->getRedistributionPool(),
            ]);
        }

        return $race;
    }

    /**
     * Start the race (move from betting → running).
     */
    public function startRace(DerbyRace $race): void
    {
        $race->update(['status' => 'running']);
    }

    /**
     * Seal result using the "least risk" algorithm:
     *   winner = horse with the SMALLEST bet pool (platform pays out least)
     *   odds   = min(50, max(1.10, totalPool × 0.80 / winnerPool))
     *
     * Then pay all winners and create next race.
     */
    public function sealResult(DerbyRace $race): DerbyRace
    {
        $pools = [
            DerbyRace::HORSE_GREEN  => $race->green_pool,
            DerbyRace::HORSE_YELLOW => $race->yellow_pool,
            DerbyRace::HORSE_RED    => $race->red_pool,
            DerbyRace::HORSE_BLACK  => $race->black_pool,
        ];

        // Least-risk winner: horse with minimum bets
        $minPool = PHP_INT_MAX;
        $winner  = DerbyRace::HORSE_GREEN;

        foreach ($pools as $horse => $pool) {
            if ($pool < $minPool) {
                $minPool = $pool;
                $winner  = $horse;
            }
        }

        // If nobody bet on the winner, platform keeps everything
        $winnerPool = $pools[$winner];

        if ($winnerPool > 0) {
            $odds = min(
                self::MAX_ODDS,
                max(self::MIN_ODDS, ($race->total_pool * self::PAYOUT_RATIO) / $winnerPool)
            );
        } else {
            $odds = self::MIN_ODDS;
        }

        $odds = round($odds, 2);

        DB::transaction(function () use ($race, $winner, $odds, $winnerPool) {
            $race->update([
                'status'       => 'finished',
                'winner_horse' => $winner,
                'winner_odds'  => $odds,
                'finished_at'  => now(),
            ]);

            // Pay winners
            if ($winnerPool > 0) {
                $winningBets = DerbyBet::where('derby_race_id', $race->id)
                    ->where('horse', $winner)
                    ->with('user.wallet')
                    ->get();

                $totalPayout = 0;

                foreach ($winningBets as $bet) {
                    $payout = round($bet->amount * $odds, 2);
                    $bet->update([
                        'status' => 'won',
                        'payout' => $payout,
                    ]);
                    $bet->user->wallet->increment('balance', $payout);
                    $totalPayout += $payout;
                }

                $race->update(['total_payout' => $totalPayout]);
            }

            // Mark losers
            DerbyBet::where('derby_race_id', $race->id)
                ->where('horse', '!=', $winner)
                ->update(['status' => 'lost']);
        });

        $race->refresh();

        // Immediately queue next race
        DerbyRace::create([
            'code'               => DerbyRace::nextCode(),
            'status'             => 'betting',
            'betting_ends_at'    => now()->addSeconds(self::BETTING_WINDOW_SECONDS),
            'redistribution_pool'=> $this->getRedistributionPool(),
        ]);

        return $race;
    }

    // ─── Betting ──────────────────────────────────────────────────────────────

    /**
     * Place a bet on the current race.
     */
    public function placeBet(User $user, int $horse, float $amount): array
    {
        if (! in_array($horse, [0, 1, 2, 3])) {
            return ['error' => 'Cheval invalide. Choisir entre 0 (Vert) et 3 (Noir).'];
        }

        if ($amount < self::MIN_BET || $amount > self::MAX_BET) {
            return ['error' => "Mise entre " . self::MIN_BET . " et " . self::MAX_BET . " FCFA"];
        }

        $race = DerbyRace::where('status', 'betting')->latest()->first();

        if (! $race) {
            return ['error' => 'Les paris sont fermés. Attendez la prochaine course.'];
        }

        // One bet per race per user
        if ($race->bets()->where('user_id', $user->id)->exists()) {
            return ['error' => 'Tu as déjà misé sur cette course.'];
        }

        $wallet = $user->wallet;
        if (! $wallet || $wallet->balance < $amount) {
            return ['error' => 'Solde insuffisant.'];
        }

        // Current live odds for this horse
        $currentPool = $this->horsePool($race, $horse);
        $newPool     = $currentPool + $amount;
        $newTotal    = $race->total_pool + $amount;

        $odds = ($newPool > 0)
            ? min(self::MAX_ODDS, max(self::MIN_ODDS, ($newTotal * self::PAYOUT_RATIO) / $newPool))
            : self::MAX_ODDS;

        $odds = round($odds, 2);

        DB::transaction(function () use ($user, $race, $horse, $amount, $odds, $wallet) {
            $wallet->decrement('balance', $amount);

            DerbyBet::create([
                'derby_race_id' => $race->id,
                'user_id'       => $user->id,
                'horse'         => $horse,
                'amount'        => $amount,
                'odds_at_bet'   => $odds,
            ]);

            // Update pool columns
            $horseKey = DerbyRace::HORSE_KEYS[$horse] . '_pool';
            $race->increment($horseKey, $amount);
            $race->increment('total_pool', $amount);
        });

        return ['success' => true, 'race_code' => $race->code, 'odds' => $odds];
    }

    // ─── State ────────────────────────────────────────────────────────────────

    public function getRaceState(DerbyRace $race, ?User $user = null): array
    {
        $totalPool = max(1, $race->total_pool);

        // Build per-horse pools and odds maps (keyed by color name for Flutter)
        $betsFcfa    = [];
        $currentOdds = [];
        $horsesArr   = [];

        foreach (DerbyRace::HORSE_KEYS as $idx => $key) {
            $pool = $race->{$key . '_pool'};
            $odds = ($pool > 0)
                ? min(self::MAX_ODDS, max(self::MIN_ODDS, ($totalPool * self::PAYOUT_RATIO) / $pool))
                : self::MAX_ODDS;
            $odds = round($odds, 2);

            $betsFcfa[$key]    = $pool;
            $currentOdds[$key] = $odds;

            $horsesArr[] = [
                'id'       => $idx,
                'key'      => $key,
                'name'     => DerbyRace::HORSE_NAMES[$idx],
                'pool'     => $pool,
                'pool_pct' => round($pool / $totalPool * 100, 1),
                'odds'     => $odds,
            ];
        }

        // Convert winner_horse integer to color string
        $winnerKey = $race->winner_horse !== null
            ? (DerbyRace::HORSE_KEYS[$race->winner_horse] ?? null)
            : null;

        // Seconds remaining in betting window
        $bettingEndsIn = 0;
        if ($race->status === 'betting' && $race->betting_ends_at) {
            $bettingEndsIn = max(0, now()->diffInSeconds($race->betting_ends_at, false));
        }

        $state = [
            'code'           => $race->code,
            'status'         => $race->status,
            'total_pool_fcfa'=> $race->total_pool,
            'bets_fcfa'      => $betsFcfa,
            'current_odds'   => $currentOdds,
            'horses'         => $horsesArr,
            'winner_horse'   => $winnerKey,         // string: 'green'|'yellow'|'red'|'black'
            'winner_odds'    => $race->winner_odds,
            'betting_ends_in'=> (int) $bettingEndsIn,
            'betting_ends_at'=> $race->betting_ends_at,
            'finished_at'    => $race->finished_at,
            'server_time'    => now()->toIso8601String(),
        ];

        if ($user) {
            $bet = $race->bets()->where('user_id', $user->id)->first();
            if ($bet) {
                $state['my_bet'] = [
                    'horse'       => DerbyRace::HORSE_KEYS[$bet->horse] ?? $bet->horse, // string
                    'amount_fcfa' => $bet->amount,
                    'odds_at_bet' => $bet->odds_at_bet,
                    'status'      => $bet->status,      // pending | won | lost
                    'won'         => $bet->status === 'won',
                    'payout_fcfa' => $bet->payout,
                ];
            } else {
                $state['my_bet'] = null;
            }
        }

        return $state;
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    protected function horsePool(DerbyRace $race, int $horse): float
    {
        $key = DerbyRace::HORSE_KEYS[$horse] . '_pool';
        return $race->{$key};
    }

    protected function getRedistributionPool(): float
    {
        return \App\Models\Draw::whereDate('draw_date', today())
            ->value('jackpot') * 0.25 ?? 200_000;
    }
}
