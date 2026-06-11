<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string|min:8',
        ]);

        // Tentatives max : 5 par IP par 15 minutes
        if ($this->hasTooManyLoginAttempts($request)) {
            return back()->withErrors(['email' => 'Trop de tentatives. Réessayez dans 15 minutes.']);
        }

        if (!Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $this->incrementLoginAttempts($request);

            Log::warning('Admin login failed', [
                'email' => $request->email,
                'ip'    => $request->ip(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        $this->clearLoginAttempts($request);

        $admin = Auth::guard('admin')->user();

        if (!$admin->is_active) {
            Auth::guard('admin')->logout();
            return back()->withErrors(['email' => 'Ce compte est désactivé.']);
        }

        // Enregistrer la dernière connexion
        $admin->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        Log::info('Admin login success', ['admin_id' => $admin->id, 'ip' => $request->ip()]);

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        Log::info('Admin logout', ['admin_id' => Auth::guard('admin')->id()]);

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Déconnexion réussie.');
    }

    // ─── Rate Limiting manuel (sans RateLimiter facade pour compatibilité) ────

    private function hasTooManyLoginAttempts(Request $request): bool
    {
        $key      = 'admin_login_' . $request->ip();
        $attempts = cache()->get($key, 0);
        return $attempts >= 5;
    }

    private function incrementLoginAttempts(Request $request): void
    {
        $key = 'admin_login_' . $request->ip();
        cache()->put($key, (cache()->get($key, 0) + 1), now()->addMinutes(15));
    }

    private function clearLoginAttempts(Request $request): void
    {
        cache()->forget('admin_login_' . $request->ip());
    }
}
