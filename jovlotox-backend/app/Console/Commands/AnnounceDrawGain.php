<?php

namespace App\Console\Commands;

use App\Models\Draw;
use App\Services\DrawService;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Commande exécutée automatiquement à 17h00 chaque jour.
 * Calcule et annonce le gain unitaire du tirage du soir.
 */
class AnnounceDrawGain extends Command
{
    protected $signature   = 'draw:announce';
    protected $description = 'Calcule et annonce le gain unitaire du tirage du jour (17h00)';

    public function handle(DrawService $drawService, NotificationService $notificationService): int
    {
        $draw = Draw::today()->where('status', 'open')->first();

        if (!$draw) {
            $this->warn('Aucun tirage ouvert trouvé pour aujourd\'hui.');
            return self::FAILURE;
        }

        if ($draw->total_pool === 0) {
            $this->warn('Cagnotte vide. Annonce reportée.');
            return self::FAILURE;
        }

        try {
            $result = $drawService->announceUnitGain($draw);

            $this->info("✅ Gain unitaire annoncé : {$result['unit_gain']} centimes");
            $this->info("   Participants : {$result['participants']}");
            $this->info("   Cagnotte totale : {$result['total_pool']} centimes");

            // Envoyer push notification à tous les participants
            $notificationService->notifyAnnouncement($draw);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('AnnounceDrawGain failed', ['error' => $e->getMessage()]);
            $this->error("Erreur : {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
