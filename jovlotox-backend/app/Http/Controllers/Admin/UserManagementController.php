<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('wallet')
            ->where('account_type', 'real')
            ->orderByDesc('created_at');

        // Recherche par téléphone ou nom
        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('phone', 'like', "%{$search}%")
                  ->orWhere('display_name', 'like', "%{$search}%");
            });
        }

        if ($request->get('banned')) {
            $query->where('is_banned', true);
        }

        $users = $query->paginate(30)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        $user->load('wallet', 'bets.draw');
        $transactions = $user->transactions()->orderByDesc('created_at')->limit(20)->get();
        $wins = $user->wins()->with('draw')->orderByDesc('created_at')->limit(10)->get();

        return view('admin.users.show', compact('user', 'transactions', 'wins'));
    }

    public function ban(Request $request, User $user)
    {
        $request->validate(['reason' => 'required|string|max:200']);

        $user->update([
            'is_banned'  => true,
            'ban_reason' => $request->reason,
        ]);

        return back()->with('success', "Utilisateur {$user->display_name} banni.");
    }

    public function unban(User $user)
    {
        $user->update(['is_banned' => false, 'ban_reason' => null]);
        return back()->with('success', "Utilisateur {$user->display_name} débanni.");
    }
}
