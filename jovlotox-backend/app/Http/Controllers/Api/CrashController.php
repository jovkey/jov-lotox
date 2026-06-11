<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrashGame;
use App\Services\CrashService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrashController extends Controller
{
    public function __construct(protected CrashService $crash) {}

    /**
     * GET /crash/current
     * Returns the current round state (waiting or running).
     */
    public function current(Request $request): JsonResponse
    {
        $game = $this->crash->getOrCreateCurrent();
        return response()->json($this->crash->getRoundState($game, $request->user()));
    }

    /**
     * POST /crash/bet
     * Place a bet on the current waiting round.
     * Body: { amount: float, auto_cashout?: float }
     */
    public function bet(Request $request): JsonResponse
    {
        $data = $request->validate([
            'amount'       => 'required|numeric|min:' . CrashService::MIN_BET . '|max:' . CrashService::MAX_BET,
            'auto_cashout' => 'nullable|numeric|min:1.01|max:500',
        ]);

        $result = $this->crash->placeBet(
            $request->user(),
            (float) $data['amount'],
            isset($data['auto_cashout']) ? (float) $data['auto_cashout'] : null
        );

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json($result, 201);
    }

    /**
     * POST /crash/cashout
     * Cash out of the current running round.
     */
    public function cashout(Request $request): JsonResponse
    {
        $result = $this->crash->cashout($request->user());

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json($result);
    }

    /**
     * GET /crash/history
     * Last 20 crashed rounds (public, no auth needed but enhanced if authenticated).
     */
    public function history(Request $request): JsonResponse
    {
        $rounds = CrashGame::where('status', 'crashed')
            ->orderByDesc('crashed_at')
            ->limit(20)
            ->get(['code', 'crash_point', 'seed', 'seed_hash', 'crashed_at']);

        return response()->json(['data' => $rounds]);
    }
}
