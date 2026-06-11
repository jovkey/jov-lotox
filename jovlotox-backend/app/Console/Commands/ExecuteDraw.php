<?php

namespace App\Console\Commands;

use App\Models\Draw;
use App\Services\DrawService;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Commande exécutée automatiquement à 20h00 chaque jour.
 * Exécute le tirage au sort et verse les gains.
 */
class ExecuteDraw extends Command
{
    protected $signature   = 'draw:execute';
    protected $description = 'Exécute le tirage quotidien et verse les gains (20h00)';

    public function handle(DrawService $drawService, NotificationService $notificationService): int
    {
        $draw = Draw::today()->where('status', 'announced')->first();

        if (!$draw) {
            $this->warn('Aucun tirage annoncé pour aujourd\'hui. Le gain a-t-il été annoncé à 17h ?');
            return self::FAILURE;
        }

        try {
            $this->info('🎰 Démarrage du tirage...');
            $result = $drawService->executeDraw($draw);

            $this->info("✅ Tirage terminé !");
            $this->info("   {$result['winners_count']} profils affichés");
            $this->info("   Gain unitaire : {$result['unit_gain']} centimes");
            $this->info("   Seed : {$result['seed']}");

            // Notifier les gagnants réels et diffuser l'animation
            $notificationService->notifyDrawResults($draw);

            // Créer le tirage du lendemain
            $drawService->getOrCreateTodayDraw();

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('ExecuteDraw failed', ['error' => $e->getMessage(), 'draw_id' => $draw->id]);
            $this->error("Erreur critique : {$e->getMessage()}");
            return self::FAILURE;
        }
    }
}
