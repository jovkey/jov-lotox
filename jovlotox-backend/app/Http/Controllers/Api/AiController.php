<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DrawWinner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiController extends Controller
{
    private const AI_URL = 'http://127.0.0.1:8001';

    /**
     * POST /api/ai/oracle
     * Prediction mysterieuse avant la mise.
     */
    public function oracle(Request $request): JsonResponse
    {
        try {
            $res = Http::timeout(8)->post(self::AI_URL . '/oracle', [
                'user_name' => $request->user()->first_name,
                'country'   => $request->user()->country,
            ]);
            return response()->json($res->json());
        } catch (\Throwable $e) {
            Log::warning('AI oracle unavailable: ' . $e->getMessage());
            $fallbacks = [
                "Les etoiles s'alignent en ta faveur ce soir... ",
                "Le cosmos murmure ton nom pour le tirage de 20h",
                "Ta chance est a son zenith aujourd'hui",
                "L'univers a coche ton ticket ce matin",
                "Vibration de victoire detectee autour de toi !",
            ];
            return response()->json(['prediction' => $fallbacks[array_rand($fallbacks)]]);
        }
    }

    /**
     * POST /api/ai/roast
     * Punchline de consolation pour les perdants.
     */
    public function roast(Request $request): JsonResponse
    {
        try {
            $res = Http::timeout(8)->post(self::AI_URL . '/roast', [
                'user_name' => $request->user()->first_name,
            ]);
            return response()->json($res->json());
        } catch (\Throwable $e) {
            Log::warning('AI roast unavailable: ' . $e->getMessage());
            $fallbacks = [
                "Pas ce soir, mais demain c'est toi !",
                "La chance prepare quelque chose de grand pour toi",
                "Les grands gagnants ont tous perdu avant de gagner",
                "Reviens demain, ta mise te cherche",
            ];
            return response()->json(['roast' => $fallbacks[array_rand($fallbacks)]]);
        }
    }

    /**
     * GET /api/ai/flex/{winnerId}
     * Image "Flex" a partager pour un gagnant.
     */
    public function flex(Request $request, int $winnerId): \Illuminate\Http\Response
    {
        $winner = DrawWinner::with('draw')
            ->where('id', $winnerId)
            ->where('user_id', $request->user()->id)
            ->where('winner_type', 'real')
            ->firstOrFail();

        try {
            $res = Http::timeout(15)->post(self::AI_URL . '/flex', [
                'winner_name' => $winner->display_name,
                'amount_fcfa' => $winner->amount_won / 100,
                'draw_date'   => $winner->draw->draw_date->format('d/m/Y'),
            ]);

            return response($res->body(), 200)
                ->header('Content-Type', 'image/png');
        } catch (\Throwable $e) {
            Log::warning('AI flex unavailable: ' . $e->getMessage());
            return response('Service IA indisponible', 503);
        }
    }
}
