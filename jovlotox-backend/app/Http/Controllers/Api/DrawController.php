<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Draw;
use App\Services\DrawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DrawController extends Controller
{
    public function __construct(private DrawService $drawService) {}

    /**
     * Données publiques du tirage du jour (cagnotte temps réel).
     * SÉCURISÉ : ne retourne JAMAIS les commission_amount ou winner_type.
     */
    public function today(): JsonResponse
    {
        $draw = Draw::today()->first()
            ?? $this->drawService->getOrCreateTodayDraw();

        return response()->json([
            'draw'           => $draw->toPublicArray(),
            'announce_time'  => '17:00',
            'draw_time'      => '20:00',
            'server_time'    => now()->format('H:i:s'),
        ]);
    }

    /**
     * Gagnants affichés du tirage du jour (20 profils sans winner_type).
     */
    public function todayWinners(): JsonResponse
    {
        $draw = Draw::today()->whereIn('status', ['drawing', 'closed'])->first();

        if (!$draw) {
            return response()->json(['message' => 'Tirage pas encore effectué.'], 404);
        }

        // Retourner uniquement les données publiques (winner_type CACHÉ par $hidden)
        $winners = $draw->winners()
            ->orderBy('display_position')
            ->get()
            ->map(fn($w) => $w->toPublicArray());

        return response()->json([
            'draw_date'    => $draw->draw_date->format('d/m/Y'),
            'unit_gain'    => $draw->unit_gain_fcfa,
            'total_pool'   => $draw->total_pool_fcfa,
            'winners'      => $winners,
            'draw_hash'    => $draw->draw_hash, // Vérifiabilité publique
        ]);
    }

    /**
     * Historique des 30 derniers tirages.
     */
    public function history(): JsonResponse
    {
        $draws = Draw::where('status', 'closed')
            ->orderByDesc('draw_date')
            ->limit(30)
            ->get()
            ->map(fn($d) => $d->toPublicArray());

        return response()->json(['draws' => $draws]);
    }

    /**
     * Gains personnels de l'utilisateur connecté.
     */
    public function myWins(Request $request): JsonResponse
    {
        $wins = $request->user()
            ->wins()
            ->with('draw')
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json($wins);
    }
}
