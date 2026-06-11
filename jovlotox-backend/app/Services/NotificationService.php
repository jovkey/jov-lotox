<?php

namespace App\Services;

use App\Models\Draw;
use App\Models\DrawWinner;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * NotificationService — Push notifications Firebase Cloud Messaging
 */
class NotificationService
{
    private string $fcmUrl = 'https://fcm.googleapis.com/fcm/send';

    /**
     * Notifie tous les participants de l'annonce du gain (17h00).
     */
    public function notifyAnnouncement(Draw $draw): void
    {
        $gainFcfa = $draw->unit_gain / 100;
        $formatted = number_format($gainFcfa, 0, ',', ' ');

        $this->sendToTopic('all_users', [
            'title' => '🏆 Gain annoncé pour ce soir !',
            'body'  => "Ce soir à 20h, chaque gagnant remportera {$formatted} FCFA. Misez maintenant !",
            'data'  => [
                'type'      => 'draw_announced',
                'draw_id'   => (string) $draw->id,
                'unit_gain' => (string) $draw->unit_gain,
            ],
        ]);
    }

    /**
     * Notifie les gagnants réels après le tirage (20h00).
     */
    public function notifyDrawResults(Draw $draw): void
    {
        // 1. Notifier les vrais gagnants personnellement
        $realWinners = DrawWinner::where('draw_id', $draw->id)
            ->where('winner_type', 'real')
            ->where('payment_status', 'paid')
            ->with('user')
            ->get();

        foreach ($realWinners as $winner) {
            if (!$winner->user?->fcm_token) continue;

            $gainFcfa  = $draw->unit_gain / 100;
            $formatted = number_format($gainFcfa, 0, ',', ' ');

            $this->sendToDevice($winner->user->fcm_token, [
                'title' => '🎉 FÉLICITATIONS ! Vous avez gagné !',
                'body'  => "{$formatted} FCFA viennent d'être crédités sur votre wallet !",
                'data'  => [
                    'type'      => 'you_won',
                    'draw_id'   => (string) $draw->id,
                    'amount'    => (string) $draw->unit_gain,
                    'navigate'  => 'wallet',
                ],
            ]);
        }

        // 2. Notifier tout le monde du tirage terminé
        $this->sendToTopic('all_users', [
            'title' => '🎰 Tirage terminé !',
            'body'  => 'Les 20 gagnants ont été sélectionnés. Vérifiez les résultats !',
            'data'  => [
                'type'    => 'draw_completed',
                'draw_id' => (string) $draw->id,
                'navigate'=> 'draw_results',
            ],
        ]);
    }

    /**
     * Notifie un utilisateur après un dépôt confirmé.
     */
    public function notifyDepositConfirmed(User $user, int $amountCentimes): void
    {
        if (!$user->fcm_token) return;

        $fcfa = number_format($amountCentimes / 100, 0, ',', ' ');

        $this->sendToDevice($user->fcm_token, [
            'title' => '✅ Dépôt confirmé',
            'body'  => "{$fcfa} FCFA ajoutés à votre wallet.",
            'data'  => ['type' => 'deposit_confirmed', 'navigate' => 'wallet'],
        ]);
    }

    // ─── FCM Helpers ──────────────────────────────────────────────────────────

    private function sendToDevice(string $token, array $notification): void
    {
        $this->sendFcm(['to' => $token], $notification);
    }

    private function sendToTopic(string $topic, array $notification): void
    {
        $this->sendFcm(['to' => "/topics/{$topic}"], $notification);
    }

    private function sendFcm(array $target, array $notification): void
    {
        try {
            $payload = array_merge($target, [
                'notification' => [
                    'title' => $notification['title'],
                    'body'  => $notification['body'],
                    'sound' => 'default',
                    'badge' => '1',
                ],
                'data'     => $notification['data'] ?? [],
                'priority' => 'high',
                'android'  => ['notification' => ['channel_id' => 'jovlotox_channel']],
                'apns'     => ['payload' => ['aps' => ['sound' => 'default']]],
            ]);

            Http::withToken(config('services.firebase.server_key'))
                ->post($this->fcmUrl, $payload);

        } catch (\Throwable $e) {
            Log::error('FCM sendFcm error', ['error' => $e->getMessage()]);
        }
    }
}
