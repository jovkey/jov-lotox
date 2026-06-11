<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VirtualUserController extends Controller
{
    public function index()
    {
        $users = User::where('account_type', 'virtual')
            ->orderByDesc('created_at')
            ->paginate(30);

        return view('admin.virtual-users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.virtual-users.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'display_name' => 'required|string|max:50',
            'phone'        => 'required|string|max:15|unique:users,phone',
            'country_code' => 'required|string|in:+228,+225,+221,+229,+226,+233,+223,+224,+222',
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'display_name'  => $data['display_name'],
                'phone'         => preg_replace('/\D/', '', $data['phone']),
                'country_code'  => $data['country_code'],
                'account_type'  => 'virtual', // ← CRUCIAL
                'is_active'     => true,
                'referral_code' => strtoupper(Str::random(8)),
            ]);

            // Wallet vide (pas de vrai argent)
            Wallet::create(['user_id' => $user->id, 'balance' => 0]);
        });

        return redirect()->route('admin.virtual.index')
            ->with('success', 'Profil virtuel créé et injecté en base.');
    }

    public function edit(User $user)
    {
        abort_if($user->account_type !== 'virtual', 403, 'Ce n\'est pas un profil virtuel.');
        return view('admin.virtual-users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->account_type !== 'virtual', 403);

        $data = $request->validate([
            'display_name' => 'required|string|max:50',
            'phone'        => "required|string|max:15|unique:users,phone,{$user->id}",
            'country_code' => 'required|string',
        ]);

        $user->update([
            'display_name' => $data['display_name'],
            'phone'        => preg_replace('/\D/', '', $data['phone']),
            'country_code' => $data['country_code'],
        ]);

        return redirect()->route('admin.virtual.index')
            ->with('success', 'Profil virtuel mis à jour.');
    }

    public function destroy(User $user)
    {
        abort_if($user->account_type !== 'virtual', 403);
        $user->delete();

        return back()->with('success', 'Profil virtuel supprimé.');
    }

    /**
     * Import en masse depuis un JSON / CSV.
     * Body: tableau de profils { display_name, phone, country_code }
     */
    public function bulkImport(Request $request)
    {
        $request->validate([
            'profiles'               => 'required|array|min:1|max:100',
            'profiles.*.display_name'=> 'required|string|max:50',
            'profiles.*.phone'       => 'required|string|max:15',
            'profiles.*.country_code'=> 'required|string',
        ]);

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($request, &$created, &$skipped) {
            foreach ($request->profiles as $profile) {
                $phone = preg_replace('/\D/', '', $profile['phone']);

                if (User::where('phone', $phone)->exists()) {
                    $skipped++;
                    continue;
                }

                $user = User::create([
                    'display_name'  => $profile['display_name'],
                    'phone'         => $phone,
                    'country_code'  => $profile['country_code'],
                    'account_type'  => 'virtual',
                    'is_active'     => true,
                    'referral_code' => strtoupper(Str::random(8)),
                ]);
                Wallet::create(['user_id' => $user->id, 'balance' => 0]);
                $created++;
            }
        });

        return redirect()->route('admin.virtual.index')
            ->with('success', "{$created} profils importés, {$skipped} ignorés (doublons).");
    }
}
