<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\FedaPayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * WalletController — Gestion du portefeuille et FedaPay
 */
class WalletController extends Controller
{
    public function __construct(private FedaPayService $fedaPay) {}

    /**
     * GET /api/wallet
     */
    public function balance(Request $request): JsonResponse
    {
        $wallet = $request->user()->wallet;

        return response()->json([
            'balance_fcfa'         => $wallet->balance / 100,
            'locked_balance_fcfa'  => $wallet->locked_balance / 100,
            'available_fcfa'       => $wallet->available_balance / 100,
            'total_deposited_fcfa' => $wallet->total_deposited / 100,
            'total_withdrawn_fcfa' => $wallet->total_withdrawn / 100,
            'total_won_fcfa'       => $wallet->total_won / 100,
            'currency'             => 'XOF',
        ]);
    }

    /**
     * POST /api/wallet/deposit
     * Initialise un paiement FedaPay et retourne le lien de paiement.
     *
     * Body: { amount: 5000 }  ← en FCFA
     */
    public function deposit(Request $request): JsonResponse
    {
        $request->validate([
            'amount'       => 'required|integer|min:500|max:5000000', // 500 – 5M FCFA
            'phone_number' => 'nullable|string',
        ]);

        $user          = $request->user();
        $amountFcfa    = (int) $request->amount;
        $amountCentimes = $amountFcfa * 100;

        // Créer la transaction en attente
        $reference = 'DEP-' . strtoupper(Str::random(12));

        $transaction = Transaction::create([
            'user_id'        => $user->id,
            'type'           => 'deposit',
            'amount'         => $amountCentimes,
            'balance_before' => $user->wallet->balance,
            'balance_after'  => $user->wallet->balance, // mis à jour au webhook
            'status'         => 'pending',
            'reference'      => $reference,
            'description'    => "Dépôt {$amountFcfa} FCFA",
            'meta'           => ['phone' => $request->phone_number],
        ]);

        // Initialiser la transaction FedaPay
        $fedaPayResult = $this->fedaPay->initializeTransaction([
            'amount'      => $amountFcfa,
            'currency'    => ['iso' => 'XOF'],
            'description' => "Recharge jovlotoX #{$reference}",
            'callback_url'=> config('app.url') . '/api/wallet/fedapay/webhook',
            'customer'    => [
                'id'    => $user->id,
                'email' => "{$user->phone}@jovlotox.com",
                'phone' => ['number' => $user->phone, 'country' => ltrim($user->country_code, '+')],
            ],
            'reference'   => $reference,
        ]);

        return response()->json([
            'reference'    => $reference,
            'payment_url'  => $fedaPayResult['payment_url'],
            'fedapay_id'   => $fedaPayResult['transaction_id'],
            'amount_fcfa'  => $amountFcfa,
            'expires_at'   => now()->addHours(2)->toIsoString(),
        ]);
    }

    /**
     * POST /api/wallet/withdraw
     * Initie un retrait vers mobile money via FedaPay Payout.
     *
     * Body: { amount: 10000, phone_number: "90000000", country_code: "+228" }
     */
    public function withdraw(Request $request): JsonResponse
    {
        $request->validate([
            'amount'       => 'required|integer|min:1000|max:2000000',
            'phone_number' => 'required|string|min:8',
            'country_code' => 'required|string',
        ]);

        $user           = $request->user();
        $amountFcfa     = (int) $request->amount;
        $amountCentimes = $amountFcfa * 100;

        $wallet = $user->wallet()->lockForUpdate()->first();

        if (!$wallet->canAfford($amountCentimes)) {
            return response()->json([
                'message'          => 'Solde insuffisant.',
                'balance_fcfa'     => $wallet->available_balance / 100,
                'requested_fcfa'   => $amountFcfa,
            ], 422);
        }

        $reference = 'WIT-' . strtoupper(Str::random(12));

        DB::transaction(function () use ($user, $wallet, $amountCentimes, $amountFcfa, $reference, $request) {

            // Débit immédiat du wallet
            $balanceBefore = $wallet->balance;
            $wallet->update([
                'balance'         => $wallet->balance - $amountCentimes,
                'total_withdrawn' => $wallet->total_withdrawn + $amountCentimes,
            ]);

            Transaction::create([
                'user_id'        => $user->id,
                'type'           => 'withdrawal',
                'amount'         => $amountCentimes,
                'balance_before' => $balanceBefore,
                'balance_after'  => $wallet->balance - $amountCentimes,
                'status'         => 'pending',
                'reference'      => $reference,
                'description'    => "Retrait {$amountFcfa} FCFA",
                'meta'           => [
                    'phone'        => $request->phone_number,
                    'country_code' => $request->country_code,
                ],
            ]);
        });

        // Déclencher le paiement FedaPay Payout
        $result = $this->fedaPay->sendPayout([
            'amount'   => $amountFcfa,
            'currency' => ['iso' => 'XOF'],
            'recipient'=> [
                'phone'   => $request->phone_number,
                'country' => ltrim($request->country_code, '+'),
            ],
            'reference'=> $reference,
        ]);

        Transaction::where('reference', $reference)
            ->update([
                'fedapay_id'        => $result['transaction_id'] ?? null,
                'fedapay_reference' => $result['reference'] ?? null,
                'status'            => $result['status'] ?? 'pending',
            ]);

        return response()->json([
            'message'       => 'Retrait initié avec succès.',
            'reference'     => $reference,
            'amount_fcfa'   => $amountFcfa,
            'status'        => $result['status'] ?? 'pending',
            'estimated_time'=> '1 à 2 minutes',
        ]);
    }

    /**
     * POST /api/wallet/fedapay/webhook
     * Callback FedaPay — crédite le wallet après confirmation de paiement.
     */
    public function fedapayWebhook(Request $request): JsonResponse
    {
        // Vérifier la signature FedaPay
        $signature = $request->header('X-FEDAPAY-SIGNATURE');
        if (!$this->fedaPay->verifyWebhookSignature($request->getContent(), $signature)) {
            return response()->json(['error' => 'Signature invalide.'], 401);
        }

        $event = $request->input('name');
        $data  = $request->input('data.object');

        if ($event !== 'transaction.approved') {
            return response()->json(['received' => true]);
        }

        $reference = $data['reference'] ?? null;
        if (!$reference) {
            return response()->json(['error' => 'Référence manquante.'], 400);
        }

        $transaction = Transaction::where('reference', $reference)
            ->where('status', 'pending')
            ->first();

        if (!$transaction) {
            return response()->json(['received' => true]); // Déjà traité
        }

        DB::transaction(function () use ($transaction, $data) {
            $wallet = Wallet::where('user_id', $transaction->user_id)->lockForUpdate()->first();

            $balanceBefore = $wallet->balance;
            $balanceAfter  = $balanceBefore + $transaction->amount;

            $wallet->update([
                'balance'         => $balanceAfter,
                'total_deposited' => $wallet->total_deposited + $transaction->amount,
            ]);

            $transaction->update([
                'status'         => 'completed',
                'balance_before' => $balanceBefore,
                'balance_after'  => $balanceAfter,
                'fedapay_id'     => $data['id'] ?? null,
                'completed_at'   => now(),
            ]);
        });

        return response()->json(['received' => true]);
    }

    /**
     * GET /api/wallet/transactions
     */
    public function transactions(Request $request): JsonResponse
    {
        $transactions = Transaction::where('user_id', $request->user()->id)
            ->whereIn('type', ['deposit', 'withdrawal', 'win', 'bet'])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn($t) => [
                'reference'    => $t->reference,
                'type'         => $t->type,
                'amount_fcfa'  => $t->amount / 100,
                'status'       => $t->status,
                'description'  => $t->description,
                'date'         => $t->created_at->format('d/m/Y H:i'),
                'sign'         => in_array($t->type, ['deposit', 'win']) ? '+' : '-',
            ]);

        return response()->json($transactions);
    }
}
