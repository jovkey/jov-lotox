<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DerbyRace;
use App\Services\DerbyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DerbyController extends Controller
{
    public function __construct(protected DerbyService $derby) {}

    /**
     * GET /derby/current
     * Returns the current race state (betting or running).
     */
    public function current(Request $request): JsonResponse
    {
        $race = $this->derby->getOrCreateCurrent();
        return response()->json($this->derby->getRaceState($race, $request->user()));
    }

    /**
     * POST /derby/bet
     * Place a bet on the current race.
     * Body: { horse: int (0-3), amount: float }
     */
    public function bet(Request $request): JsonResponse
    {
        $data = $request->validate([
            'horse'  => 'required|integer|in:0,1,2,3',
            'amount' => 'required|numeric|min:' . DerbyService::MIN_BET . '|max:' . DerbyService::MAX_BET,
        ]);

        $result = $this->derby->placeBet(
            $request->user(),
            (int) $data['horse'],
            (float) $data['amount']
        );

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json($result, 201);
    }

    /**
     * GET /derby/history
     * Last 20 finished races (public).
     */
    public function history(Request $request): JsonResponse
    {
        $races = DerbyRace::where('status', 'finished')
            ->orderByDesc('finished_at')
            ->limit(20)
            ->get([
                'code', 'winner_horse', 'winner_odds',
                'total_pool', 'total_payout', 'finished_at',
            ]);

        // Attach horse name
        $races->transform(function ($race) {
            $race->winner_name = DerbyRace::HORSE_NAMES[$race->winner_horse] ?? '?';
            return $race;
        });

        return response()->json(['data' => $races]);
    }
}
