<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SmsService — Envoi de SMS OTP
 *
 * .env :
 *   SMS_PROVIDER=africas_talking        (production)
 *   SMS_PROVIDER=africas_talking_sandbox (tests gratuits)
 *   SMS_PROVIDER=twilio
 *   SMS_PROVIDER=log                    (dev local uniquement)
 *
 * AfricasTalking sandbox → https://simulator.africastalking.com
 */
class SmsService
{
    public function send(string $phone, string $message): bool
    {
        $provider = config('services.sms.provider', 'log');

        try {
            return match ($provider) {
                'africas_talking'         => $this->sendViaAfricasTalking($phone, $message, false),
                'africas_talking_sandbox' => $this->sendViaAfricasTalking($phone, $message, true),
                'twilio'                  => $this->sendViaTwilio($phone, $message),
                default                   => $this->logOnly($phone, $message),
            };
        } catch (\Throwable $e) {
            Log::error('SmsService::send failed', [
                'phone' => substr($phone, 0, 6) . '****',
                'error' => $e->getMessage(),
            ]);
            // On ne bloque pas l'app en cas d'échec SMS
            return false;
        }
    }

    // ─── AfricasTalking ───────────────────────────────────────────────────────

    private function sendViaAfricasTalking(string $phone, string $message, bool $sandbox): bool
    {
        $url = $sandbox
            ? 'https://api.sandbox.africastalking.com/version1/messaging'
            : 'https://api.africastalking.com/version1/messaging';

        $response = Http::withHeaders([
            'apiKey' => config('services.africas_talking.api_key'),
            'Accept' => 'application/json',
        ])->asForm()->post($url, [
            'username' => config('services.africas_talking.username'),
            'to'       => $phone,
            'message'  => $message,
            'from'     => $sandbox ? null : config('services.africas_talking.sender', 'jovlotoX'),
        ]);

        $body    = $response->json();
        $success = $response->successful()
            && isset($body['SMSMessageData']['Recipients'][0]['status'])
            && str_contains($body['SMSMessageData']['Recipients'][0]['status'], 'Success');

        Log::info('SMS AfricasTalking ' . ($sandbox ? '[SANDBOX]' : '[PROD]'), [
            'phone'   => substr($phone, 0, 6) . '****',
            'success' => $success,
            'status'  => $body['SMSMessageData']['Recipients'][0]['status'] ?? 'unknown',
        ]);

        return $success;
    }

    // ─── Twilio ───────────────────────────────────────────────────────────────

    private function sendViaTwilio(string $phone, string $message): bool
    {
        $sid   = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $from  = config('services.twilio.from');

        $response = Http::withBasicAuth($sid, $token)
            ->asForm()
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To'   => $phone,
                'From' => $from,
                'Body' => $message,
            ]);

        $success = $response->successful();
        Log::info('SMS Twilio', ['success' => $success]);
        return $success;
    }

    // ─── Log uniquement (dev) ─────────────────────────────────────────────────

    private function logOnly(string $phone, string $message): bool
    {
        Log::channel('single')->info("[SMS DEV] To: {$phone} | {$message}");
        return true;
    }
}
