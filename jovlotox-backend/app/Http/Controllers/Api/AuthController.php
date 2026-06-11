<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * POST /api/auth/register
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'first_name'            => 'required|string|max:50',
            'last_name'             => 'required|string|max:50',
            'email'                 => 'required|email|unique:users,email',
            'password'              => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'country'               => 'required|string|max:100',
            'country_code'          => 'required|string|max:5',
        ], [
            'email.unique'          => 'Cet email est deja utilise.',
            'password.confirmed'    => 'Les mots de passe ne correspondent pas.',
            'password.min'          => 'Le mot de passe doit contenir au moins 8 caracteres.',
            'password.mixed_case'   => 'Le mot de passe doit contenir une majuscule et une minuscule.',
            'password.numbers'      => 'Le mot de passe doit contenir au moins un chiffre.',
        ]);

        $user = User::create([
            'first_name'   => $request->first_name,
            'last_name'    => $request->last_name,
            'email'        => strtolower($request->email),
            'password'     => Hash::make($request->password),
            'country'      => $request->country,
            'country_code' => $request->country_code,
            'account_type' => 'real',
            'is_active'    => true,
        ]);

        $token = $user->createToken('jovlotox-app')->plainTextToken;

        return response()->json([
            'message' => 'Compte cree avec succes. Bienvenue sur jovlotoX !',
            'token'   => $token,
            'user'    => $this->userResource($user->load('wallet')),
        ], 201);
    }

    /**
     * POST /api/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', strtolower($request->email))->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Email ou mot de passe incorrect.',
            ], 401);
        }

        if (!$user->is_active || $user->is_banned) {
            return response()->json([
                'message' => 'Ce compte est suspendu. Contactez le support.',
            ], 403);
        }

        $user->tokens()->delete();

        if ($request->fcm_token) {
            $user->update(['fcm_token' => $request->fcm_token]);
        }

        $token = $user->createToken('jovlotox-app')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->userResource($user->load('wallet')),
        ]);
    }

    /**
     * GET /api/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userResource($request->user()->load('wallet')),
        ]);
    }

    /**
     * PUT /api/me
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $request->validate([
            'first_name' => 'nullable|string|max:50',
            'last_name'  => 'nullable|string|max:50',
            'country'    => 'nullable|string|max:100',
            'fcm_token'  => 'nullable|string',
        ]);

        $request->user()->update($request->only(
            'first_name', 'last_name', 'country', 'fcm_token'
        ));

        return response()->json(['message' => 'Profil mis a jour.']);
    }

    /**
     * POST /api/auth/change-password
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required',
            'password'         => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ]);

        if (!Hash::check($request->current_password, $request->user()->password)) {
            return response()->json(['message' => 'Mot de passe actuel incorrect.'], 422);
        }

        $request->user()->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Mot de passe modifie avec succes.']);
    }

    /**
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Deconnecte avec succes.']);
    }

    // Helper

    private function userResource(User $user): array
    {
        return [
            'id'            => $user->id,
            'first_name'    => $user->first_name,
            'last_name'     => $user->last_name,
            'full_name'     => $user->full_name,
            'initials'      => $user->initials,
            'email'         => $user->email,
            'country'       => $user->country,
            'country_code'  => $user->country_code,
            'referral_code' => $user->referral_code,
            'wallet'        => [
                'balance_fcfa'   => ($user->wallet?->balance ?? 0) / 100,
                'total_won_fcfa' => ($user->wallet?->total_won ?? 0) / 100,
            ],
            'member_since'  => $user->created_at->format('M Y'),
        ];
    }
}