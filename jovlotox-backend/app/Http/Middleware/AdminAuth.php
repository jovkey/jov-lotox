<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuth
{
    public function handle(Request $request, Closure $next, string $permission = null)
    {
        // Vérifier la garde admin
        if (!Auth::guard('admin')->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Non autorisé.'], 401);
            }
            return redirect()->route('admin.login')
                ->with('error', 'Veuillez vous connecter pour accéder à cette page.');
        }

        $admin = Auth::guard('admin')->user();

        // Vérifier si le compte est actif
        if (!$admin->is_active) {
            Auth::guard('admin')->logout();
            return redirect()->route('admin.login')
                ->with('error', 'Ce compte administrateur est désactivé.');
        }

        // Vérifier une permission spécifique si fournie
        if ($permission && !$admin->hasPermission($permission)) {
            abort(403, 'Permission insuffisante.');
        }

        return $next($request);
    }
}
