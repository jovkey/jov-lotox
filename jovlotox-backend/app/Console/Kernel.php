<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Planification automatique des tâches jovlotoX.
     *
     * Cron requis sur le serveur :
     *   * * * * * php /var/www/jovlotox/artisan schedule:run >> /dev/null 2>&1
     */
    protected function schedule(Schedule $schedule): void
    {
        // 17h00 — Annonce du gain unitaire (heure de Lomé / Abidjan = UTC+0 en hivernage)
        $schedule->command('draw:announce')
            ->dailyAt('17:00')
            ->timezone('Africa/Abidjan')
            ->withoutOverlapping()
            ->onFailure(function () {
                // TODO: alerter l'admin via Slack/email
            });

        // 20h00 — Exécution du tirage et versement des gains
        $schedule->command('draw:execute')
            ->dailyAt('20:00')
            ->timezone('Africa/Abidjan')
            ->withoutOverlapping()
            ->onFailure(function () {
                // TODO: alerter l'admin via Slack/email
            });

        // 00h01 — Créer le tirage du nouveau jour
        $schedule->call(function () {
            app(\App\Services\DrawService::class)->getOrCreateTodayDraw();
        })->dailyAt('00:01')->timezone('Africa/Abidjan');
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
