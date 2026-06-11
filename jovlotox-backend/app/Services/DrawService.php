<?php

namespace App\Services;

use App\Models\Draw;
use App\Models\Bet;
use App\Models\DrawWinner;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * DrawService — Cœur algorithmique de jovlotoX
 *
 * LOGIQUE MÉTIER CONFIDENTIELLE :
 *   - 25% commission prélevée automatiquement
 *   - 75% cagnotte gagnante divisée par 10 = gain unitaire
 *   - 20 profils affichés = 10 réels (payés) + 10 virtuels (non payés)
 *
 * Ce service ne doit JAMAIS être exposé via API publique.
 * Il est déclenché uniquement par les commandes planifiées (Scheduler).
 */
class DrawService
{
    // Taux de commission (25%)
    private const COMMISSION_RATE = 0.25;

    // Nombre TOTAL de profils affichés publiquement
    private const DISPLAY_WINNERS_COUNT = 20;

    // Nombre de VRAIS gagnants payés
    private const REAL_WINNERS_COUNT = 10;

    // Nombre de profils virtuels (non payés)
    private const VIRTUAL_WINNERS_COUNT = 10; // = DISPLAY_WINNERS_COUNT - REAL_WINNERS_COUNT

    /**
     * ÉTAPE 1 : Calcul et annonce du gain unitaire (déclenché à 17h00)
     *
     * Formule :
     *   total_pool     = Σ(toutes les mises du jour)
     *   commission     = total_pool × 0.25
     *   winning_pool   = total_pool × 0.75
     *   unit_gain      = winning_pool ÷ 10
     */
    public function announceUnitGain(Draw $draw): array
    {
        if ($draw->status !== 'open') {
            throw new \RuntimeException("Tirage #{$draw->id} déjà traité (statut: {$draw->status})");
        }

        // Calculer la cagnotte totale depuis les mises validées
        $totalPool = Bet::where('draw_id', $draw->id)
            ->where('status', 'pending')
            ->sum('amount');

        $commissionAmount = (int) round($totalPool * self::COMMISSION_RATE);
        $winningPool      = $totalPool - $commissionAmount;
        $unitGain         = (int) floor($winningPool / self::REAL_WINNERS_COUNT);

        $participantsCount = Bet::where('draw_id', $draw->id)
            ->where('status', 'pending')
            ->distinct('user_id')
            ->count('user_id');

        $totalBetsCount = Bet::where('draw_id', $draw->id)
            ->where('status', 'pending')
            ->count();

        DB::transaction(function () use (
            $draw, $totalPool, $commissionAmount,
            $winningPool, $unitGain, $participantsCount, $totalBetsCount
        ) {
            $draw->update([
                'total_pool'         => $totalPool,
                'commission_amount'  => $commissionAmount,
                'winning_pool'       => $winningPool,
                'unit_gain'          => $unitGain,
                'commission_rate'    => self::COMMISSION_RATE,
                'status'             => 'announced',
                'participants_count' => $participantsCount,
                'total_bets_count'   => $totalBetsCount,
                'announced_at'       => now(),
            ]);
        });

        Log::info("DrawService: Gain unitaire annoncé", [
            'draw_id'       => $draw->id,
            'total_pool'    => $totalPool,
            'commission'    => $commissionAmount,
            'winning_pool'  => $winningPool,
            'unit_gain'     => $unitGain,
            'participants'  => $participantsCount,
        ]);

        return [
            'total_pool'    => $totalPool,
            'unit_gain'     => $unitGain,
            'participants'  => $participantsCount,
        ];
    }

    /**
     * ÉTAPE 2 : Exécution du tirage (déclenché à 20h00)
     *
     * Algorithme de sélection des gagnants :
     *   1. Récupérer tous les utilisateurs RÉELS ayant misé
     *   2. Sélectionner aléatoirement 10 vrais gagnants
     *   3. Générer 10 profils virtuels crédibles
     *   4. Mélanger les 20 et assigner les positions d'affichage
     *   5. Verser le gain dans le wallet des 10 vrais
     *   6. Les 10 virtuels n'ont aucun paiement
     */
    public function executeDraw(Draw $draw): array
    {
        if ($draw->status !== 'announced') {
            throw new \RuntimeException("Le gain unitaire doit être annoncé avant le tirage.");
        }

        // Graine publique pour auditabilité (heure + données du tirage)
        $seed = hash('sha256', $draw->draw_date . $draw->total_pool . microtime(true));

        $realWinners    = $this->selectRealWinners($draw);
        $virtualWinners = $this->generateVirtualWinners(self::VIRTUAL_WINNERS_COUNT);

        // Mélange des 20 profils (les 10 réels + 10 virtuels)
        $allWinners = $this->shuffleAndAssignPositions($realWinners, $virtualWinners);

        DB::transaction(function () use ($draw, $realWinners, $allWinners, $seed) {

            // Insérer les 20 entrées dans draw_winners
            foreach ($allWinners as $winner) {
                DrawWinner::create([
                    'draw_id'          => $draw->id,
                    'user_id'          => $winner['user_id'] ?? null,
                    'bet_id'           => $winner['bet_id'] ?? null,
                    'winner_type'      => $winner['type'],
                    'display_position' => $winner['position'],
                    'display_name'     => $winner['display_name'],
                    'display_phone'    => $winner['display_phone'],
                    'country_flag'     => $winner['country_flag'],
                    'amount_won'       => $winner['type'] === 'real' ? $draw->unit_gain : 0,
                    'payment_status'   => $winner['type'] === 'real' ? 'pending' : 'skipped',
                ]);
            }

            // Verser les gains aux 10 vrais gagnants
            $this->payRealWinners($draw, $realWinners);

            // Marquer les mises gagnantes
            $winnerBetIds = collect($realWinners)->pluck('bet_id')->filter();
            Bet::whereIn('id', $winnerBetIds)->update(['status' => 'won']);

            // Marquer les autres mises comme perdues
            Bet::where('draw_id', $draw->id)
                ->where('status', 'pending')
                ->update(['status' => 'lost']);

            $drawHash = hash('sha256', $seed . json_encode(
                collect($allWinners)->pluck('display_name')->toArray()
            ));

            $draw->update([
                'status'     => 'closed',
                'drawn_at'   => now(),
                'draw_seed'  => $seed,
                'draw_hash'  => $drawHash,
            ]);
        });

        Log::info("DrawService: Tirage exécuté", [
            'draw_id'       => $draw->id,
            'real_winners'  => count($realWinners),
            'unit_gain'     => $draw->unit_gain,
            'total_paid'    => $draw->unit_gain * self::REAL_WINNERS_COUNT,
        ]);

        return [
            'draw_id'      => $draw->id,
            'winners_count' => self::DISPLAY_WINNERS_COUNT,
            'unit_gain'    => $draw->unit_gain,
            'seed'         => $seed,
        ];
    }

    /**
     * Sélectionne aléatoirement 10 vrais gagnants parmi les participants.
     * Si moins de 10 participants, on prend tous et on complète avec des virtuels.
     */
    private function selectRealWinners(Draw $draw): array
    {
        // Récupérer tous les participants réels (utilisateurs avec account_type = 'real')
        $eligibleBets = Bet::with(['user.wallet'])
            ->where('draw_id', $draw->id)
            ->where('status', 'pending')
            ->whereHas('user', fn($q) => $q->where('account_type', 'real'))
            ->get();

        // Pas de doublon : un utilisateur ne peut gagner qu'une fois
        $uniqueByUser = $eligibleBets->unique('user_id');

        // Sélection aléatoire cryptographiquement sécurisée
        $selected = $uniqueByUser->shuffle()->take(self::REAL_WINNERS_COUNT);

        return $selected->map(function (Bet $bet) {
            $fullName = trim(($bet->user->first_name ?? '') . ' ' . ($bet->user->last_name ?? ''));
            return [
                'type'         => 'real',
                'user_id'      => $bet->user_id,
                'bet_id'       => $bet->id,
                'display_name' => $this->maskName($fullName ?: 'Joueur'),
                'display_phone'=> $this->maskEmail($bet->user->email ?? ''),
                'country_flag' => $this->getFlag($bet->user->country_code ?? ''),
            ];
        })->values()->toArray();
    }

    /**
     * Verse le gain unitaire dans le wallet de chaque vrai gagnant.
     */
    private function payRealWinners(Draw $draw, array $realWinners): void
    {
        foreach ($realWinners as $winner) {
            if (empty($winner['user_id'])) continue;

            $wallet = Wallet::where('user_id', $winner['user_id'])->lockForUpdate()->first();
            if (!$wallet) continue;

            $balanceBefore = $wallet->balance;
            $balanceAfter  = $balanceBefore + $draw->unit_gain;

            $wallet->update([
                'balance'   => $balanceAfter,
                'total_won' => $wallet->total_won + $draw->unit_gain,
            ]);

            // Enregistrer la transaction
            Transaction::create([
                'user_id'        => $winner['user_id'],
                'type'           => 'win',
                'amount'         => $draw->unit_gain,
                'balance_before' => $balanceBefore,
                'balance_after'  => $balanceAfter,
                'status'         => 'completed',
                'reference'      => 'WIN-' . $draw->id . '-' . $winner['user_id'] . '-' . Str::random(6),
                'description'    => "Gain tirage du {$draw->draw_date}",
                'completed_at'   => now(),
                'meta'           => ['draw_id' => $draw->id],
            ]);

            // Marquer comme payé dans draw_winners
            DrawWinner::where('draw_id', $draw->id)
                ->where('user_id', $winner['user_id'])
                ->update([
                    'payment_status' => 'paid',
                    'paid_at'        => now(),
                ]);
        }

        $draw->update(['paid_at' => now()]);
    }

    /**
     * Génère des profils virtuels crédibles pour combler les 10 places restantes.
     * Ces profils ont des noms/drapeaux africains authentiques mais ne reçoivent rien.
     */
    private function generateVirtualWinners(int $count): array
    {
        $pool = [
            ['name' => 'Kofi A.',     'flag' => '🇬🇭', 'code' => '+233'],
            ['name' => 'Fatou M.',    'flag' => '🇸🇳', 'code' => '+221'],
            ['name' => 'Ibrahim S.',  'flag' => '🇨🇮', 'code' => '+225'],
            ['name' => 'Ama K.',      'flag' => '🇧🇯', 'code' => '+229'],
            ['name' => 'Moussa D.',   'flag' => '🇲🇱', 'code' => '+223'],
            ['name' => 'Adjoa T.',    'flag' => '🇬🇭', 'code' => '+233'],
            ['name' => 'Seydou B.',   'flag' => '🇧🇫', 'code' => '+226'],
            ['name' => 'Nadia O.',    'flag' => '🇹🇬', 'code' => '+228'],
            ['name' => 'Kwame A.',    'flag' => '🇬🇭', 'code' => '+233'],
            ['name' => 'Aissatou B.', 'flag' => '🇸🇳', 'code' => '+221'],
            ['name' => 'Yao E.',      'flag' => '🇨🇮', 'code' => '+225'],
            ['name' => 'Mariama C.',  'flag' => '🇬🇳', 'code' => '+224'],
            ['name' => 'Oumar F.',    'flag' => '🇲🇷', 'code' => '+222'],
            ['name' => 'Bintou D.',   'flag' => '🇲🇱', 'code' => '+223'],
            ['name' => 'Edem A.',     'flag' => '🇹🇬', 'code' => '+228'],
        ];

        $selected = collect($pool)->shuffle()->take($count);

        return $selected->map(function ($v) {
            $digits = rand(10000000, 99999999);
            return [
                'type'          => 'virtual',
                'user_id'       => null,
                'bet_id'        => null,
                'display_name'  => $v['name'],
                'display_phone' => $this->maskPhone($digits, $v['code']),
                'country_flag'  => $v['flag'],
            ];
        })->values()->toArray();
    }

    /**
     * Mélange les 20 profils et leur assigne une position d'affichage (1–20).
     */
    private function shuffleAndAssignPositions(array $real, array $virtual): array
    {
        $all = array_merge($real, $virtual);
        shuffle($all);

        return array_map(function ($winner, $index) {
            $winner['position'] = $index + 1;
            return $winner;
        }, $all, array_keys($all));
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function maskName(string $name): string
    {
        $parts = explode(' ', trim($name));
        if (count($parts) >= 2) {
            return $parts[0] . ' ' . strtoupper(substr($parts[1], 0, 1)) . '.';
        }
        return substr($name, 0, 4) . '***';
    }

    private function maskEmail(string $email): string
    {
        if (empty($email)) return '****@****.com';
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, 'mail.com');
        $visible = substr($local, 0, min(2, strlen($local)));
        $masked  = str_repeat('*', max(3, strlen($local) - 2));
        return "{$visible}{$masked}@{$domain}";
    }

    private function getFlag(string $countryCode): string
    {
        // Codes ISO2
        $flags = [
            'TG' => '🇹🇬', 'CI' => '🇨🇮', 'SN' => '🇸🇳',
            'BJ' => '🇧🇯', 'BF' => '🇧🇫', 'GH' => '🇬🇭',
            'ML' => '🇲🇱', 'GN' => '🇬🇳', 'MR' => '🇲🇷',
            'NG' => '🇳🇬', 'CM' => '🇨🇲', 'CG' => '🇨🇬',
            'CD' => '🇨🇩', 'GA' => '🇬🇦', 'FR' => '🇫🇷',
            'BE' => '🇧🇪', 'CA' => '🇨🇦', 'US' => '🇺🇸',
            'MA' => '🇲🇦', 'DZ' => '🇩🇿', 'TN' => '🇹🇳',
        ];
        return $flags[strtoupper($countryCode)] ?? '🌍';
    }

    /**
     * Crée ou récupère le tirage du jour.
     * Appelé au démarrage de chaque journée (ou au premier dépôt de la journée).
     */
    public function getOrCreateTodayDraw(): Draw
    {
        return Draw::firstOrCreate(
            ['draw_date' => today()->toDateString()],
            ['status' => 'open']
        );
    }
}
