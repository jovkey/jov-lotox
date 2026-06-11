<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WalletManagementController extends Controller
{
    public function index(Request $request)
    {
        $wallets = Wallet::with('user')
            ->whereHas('user', fn($q) => $q->where('account_type', 'real'))
            ->orderByDesc('balance')
            ->paginate(30);

        return view('admin.wallets.index', compact('wallets'));
    }

    public function show(Wallet $wallet)
    {
        $wallet->load('user');
        $transactions = Transaction::where('user_id', $wallet->user_id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.wallets.show', compact('wallet', 'transactions'));
    }

    /**
     * Crédit manuel (ajustement, litige, bonus).
     */
    public function credit(Request $request, Wallet $wallet)
    {
        $request->validate([
            'amount_fcfa' => 'required|integer|min:1|max:10000000',
            'reason'      => 'required|string|max:200',
        ]);

        $amountCentimes = $request->amount_fcfa * 100;

        DB::transaction(function () use ($wallet, $amountCentimes, $request) {
            $before = $wallet->balance;

            $wallet->update([
                'balance' => $wallet->balance + $amountCentimes,
            ]);

            Transaction::create([
                'user_id'        => $wallet->user_id,
                'type'           => 'deposit',
                'amount'         => $amountCentimes,
                'balance_before' => $before,
                'balance_after'  => $before + $amountCentimes,
                'status'         => 'completed',
                'reference'      => 'ADM-CR-' . strtoupper(Str::random(8)),
                'description'    => '[ADMIN] Crédit manuel : ' . $request->reason,
                'completed_at'   => now(),
            ]);
        });

        Log::info('Admin wallet credit', [
            'admin'    => auth('admin')->id(),
            'wallet'   => $wallet->id,
            'amount'   => $amountCentimes,
            'reason'   => $request->reason,
        ]);

        return back()->with('success', "Wallet crédité de {$request->amount_fcfa} FCFA.");
    }

    /**
     * Débit manuel (correction d'erreur, litige).
     */
    public function debit(Request $request, Wallet $wallet)
    {
        $request->validate([
            'amount_fcfa' => 'required|integer|min:1',
            'reason'      => 'required|string|max:200',
        ]);

        $amountCentimes = $request->amount_fcfa * 100;

        if ($wallet->balance < $amountCentimes) {
            return back()->with('error', 'Solde insuffisant pour ce débit.');
        }

        DB::transaction(function () use ($wallet, $amountCentimes, $request) {
            $before = $wallet->balance;

            $wallet->update([
                'balance' => $wallet->balance - $amountCentimes,
            ]);

            Transaction::create([
                'user_id'        => $wallet->user_id,
                'type'           => 'withdrawal',
                'amount'         => $amountCentimes,
                'balance_before' => $before,
                'balance_after'  => $before - $amountCentimes,
                'status'         => 'completed',
                'reference'      => 'ADM-DB-' . strtoupper(Str::random(8)),
                'description'    => '[ADMIN] Débit manuel : ' . $request->reason,
                'completed_at'   => now(),
            ]);
        });

        Log::warning('Admin wallet debit', [
            'admin'  => auth('admin')->id(),
            'wallet' => $wallet->id,
            'amount' => $amountCentimes,
        ]);

        return back()->with('success', "Wallet débité de {$request->amount_fcfa} FCFA.");
    }

    public function transactions(Request $request)
    {
        $transactions = Transaction::with('user')
            ->whereIn('type', ['deposit', 'withdrawal', 'win', 'bet'])
            ->orderByDesc('created_at')
            ->paginate(30);

        return view('admin.wallets.transactions', compact('transactions'));
    }

    public function pendingWithdrawals()
    {
        $withdrawals = Transaction::with('user')
            ->where('type', 'withdrawal')
            ->where('status', 'pending')
            ->orderBy('created_at')
            ->get();

        return view('admin.wallets.withdrawals', compact('withdrawals'));
    }
}
