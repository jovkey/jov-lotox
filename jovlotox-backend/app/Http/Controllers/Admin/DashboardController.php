<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bet;
use App\Models\Draw;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Draw::today()->first();

        $stats = [
            // Tirage du jour
            'today_pool_fcfa'       => $today ? $today->total_pool / 100 : 0,
            'today_commission_fcfa' => $today ? $today->commission_amount / 100 : 0,
            'today_winning_pool'    => $today ? $today->winning_pool / 100 : 0,
            'today_unit_gain'       => $today ? $today->unit_gain / 100 : 0,
            'today_participants'    => $today?->participants_count ?? 0,
            'today_status'          => $today?->status ?? 'open',

            // Utilisateurs
            'total_real_users'      => User::where('account_type', 'real')->count(),
            'total_virtual_users'   => User::where('account_type', 'virtual')->count(),
            'new_users_today'       => User::where('account_type', 'real')
                                          ->whereDate('created_at', today())->count(),

            // Finances globales
            'total_deposited_fcfa'  => Wallet::sum('total_deposited') / 100,
            'total_withdrawn_fcfa'  => Wallet::sum('total_withdrawn') / 100,
            'total_won_fcfa'        => Wallet::sum('total_won') / 100,

            // Transactions du jour
            'deposits_today'        => Transaction::whereDate('created_at', today())
                                          ->where('type', 'deposit')
                                          ->where('status', 'completed')
                                          ->sum('amount') / 100,
            'withdrawals_today'     => Transaction::whereDate('created_at', today())
                                          ->where('type', 'withdrawal')
                                          ->where('status', 'completed')
                                          ->sum('amount') / 100,
            'bets_today_count'      => Bet::whereDate('created_at', today())->count(),

            // Historique récent
            'recent_draws'          => Draw::orderByDesc('draw_date')->limit(7)->get()
                                          ->map(fn($d) => [
                                              'date'         => $d->draw_date->format('d/m'),
                                              'pool'         => $d->total_pool / 100,
                                              'commission'   => $d->commission_amount / 100,
                                              'unit_gain'    => $d->unit_gain / 100,
                                              'status'       => $d->status,
                                          ]),
        ];

        $recentTransactions = Transaction::with('user')
            ->whereIn('type', ['deposit', 'withdrawal', 'win'])
            ->where('status', 'completed')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentTransactions', 'today'));
    }

    /**
     * Endpoint AJAX — données temps réel du tirage en cours.
     * Appelé toutes les 30 secondes via JavaScript.
     */
    public function realtimeStats(): JsonResponse
    {
        $today = Draw::today()->first();

        return response()->json([
            'total_pool_fcfa'   => $today ? $today->total_pool / 100 : 0,
            'commission_fcfa'   => $today ? $today->commission_amount / 100 : 0,
            'winning_pool_fcfa' => $today ? $today->winning_pool / 100 : 0,
            'unit_gain_fcfa'    => $today ? $today->unit_gain / 100 : 0,
            'participants'      => $today?->participants_count ?? 0,
            'bets_count'        => $today ? Bet::where('draw_id', $today->id)->count() : 0,
            'status'            => $today?->status ?? 'open',
            'server_time'       => now()->format('H:i:s'),
        ]);
    }
}
