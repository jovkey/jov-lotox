<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * FedaPayService — Intégration complète de l'API FedaPay
 *
 * Documentation : https://docs.fedapay.com
 * Environnements : sandbox (test) et live (production)
 */
class FedaPayService
{
    private string $baseUrl;
    private string $secretKey;
    private string $webhookSecret;

    public function __construct()
    {
        $isLive = config('app.env') === 'production';

        $this->baseUrl       = $isLive
            ? 'https://api.fedapay.com/v1'
            : 'https://sandbox-api.fedapay.com/v1';

        $this->secretKey     = config('services.fedapay.secret_key');
        $this->webhookSecret = config('services.fedapay.webhook_secret');
    }

    /**
     * Initialise une transaction de dépôt.
     * Retourne l'URL de paiement FedaPay (redirection mobile ou WebView).
     */
    public function initializeTransaction(array $data): array
    {
        try {
            $response = Http::withToken($this->secretKey)
                ->post("{$this->baseUrl}/transactions", $data);

            if (!$response->successful()) {
                Log::error('FedaPay initializeTransaction error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                throw new \RuntimeException('Erreur FedaPay: ' . $response->json('message', 'Erreur inconnue'));
            }

            $transaction = $response->json('v1/transaction');
            $token       = $transaction['token'] ?? null;

            // Générer le lien de paiement FedaPay
            $paymentUrl = $token
                ? ($this->baseUrl === 'https://api.fedapay.com/v1'
                    ? "https://me.fedapay.com/{$token}"
                    : "https://sandbox-me.fedapay.com/{$token}")
                : null;

            return [
                'transaction_id' => $transaction['id'] ?? null,
                'token'          => $token,
                'payment_url'    => $paymentUrl,
                'status'         => $transaction['status'] ?? 'pending',
            ];

        } catch (\Throwable $e) {
            Log::error('FedaPay initializeTransaction exception', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Envoie un paiement sortant (retrait / payout) vers le mobile money.
     */
    public function sendPayout(array $data): array
    {
        try {
            $response = Http::withToken($this->secretKey)
                ->post("{$this->baseUrl}/payouts", $data);

            if (!$response->successful()) {
                Log::error('FedaPay sendPayout error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                throw new \RuntimeException('Erreur payout FedaPay: ' . $response->json('message', 'Erreur'));
            }

            $payout = $response->json('v1/payout');

            return [
                'transaction_id' => $payout['id'] ?? null,
                'reference'      => $payout['reference'] ?? null,
                'status'         => $payout['status'] ?? 'pending',
            ];

        } catch (\Throwable $e) {
            Log::error('FedaPay sendPayout exception', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Vérifie la signature du webhook FedaPay.
     * La signature est un HMAC-SHA256 du corps de la requête.
     */
    public function verifyWebhookSignature(string $payload, ?string $signature): bool
    {
        if (!$signature || !$this->webhookSecret) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $payload, $this->webhookSecret);
        return hash_equals($expected, $signature);
    }

    /**
     * Récupère les détails d'une transaction FedaPay par son ID.
     */
    public function getTransaction(string $fedapayId): array
    {
        $response = Http::withToken($this->secretKey)
            ->get("{$this->baseUrl}/transactions/{$fedapayId}");

        return $response->json('v1/transaction', []);
    }
}
