<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bet;
use App\Models\Transaction;
use App\Services\DrawService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BetController — Gestion des mises quotidiennes
 */
class BetController extends Controller
{
    public function __construct(private DrawService $drawService) {}

    /**
     * POST /api/bets
     * Place une mise sur le tirage du jour.
     *
     * Body: { amount: 2000 }  ← en FCFA
     */
    public function placeBet(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => 'required|integer|min:100|max:1000000',
        ]);

        $user           = $request->user();
        $amountFcfa     = (int) $request->amount;
        $amountCentimes = $amountFcfa * 100;

        // Récupérer le tirage du jour
        $draw = $this->drawService->getOrCreateTodayDraw();

        if (!$draw->isOpen()) {
            return response()->json([
                'message' => 'Les mises sont closes pour aujourd\'hui. Revenez demain !',
                'status'  => $draw->status,
            ], 422);
        }

        $wallet = $user->wallet()->lockForUpdate()->first();

        if (!$wallet->canAfford($amountCentimes)) {
            return response()->json([
                'message'        => 'Solde insuffisant. Rechargez votre wallet.',
                'balance_fcfa'   => $wallet->available_balance / 100,
                'requested_fcfa' => $amountFcfa,
                'missing_fcfa'   => ($amountCentimes - $wallet->available_balance) / 100,
            ], 422);
        }

        $bet = DB::transaction(function () use ($user, $draw, $wallet, $amountCentimes, $amountFcfa) {

            $balanceBefore = $wallet->balance;

            // Débit du wallet
            $wallet->update([
                'balance' => $wallet->balance - $amountCentimes,
            ]);

            // Créer la mise
            $bet = Bet::create([
                'user_id' => $user->id,
                'draw_id' => $draw->id,
                'amount'  => $amountCentimes,
                'status'  => 'pending',
            ]);

            // Enregistrer la transaction
            Transaction::create([
                'user_id'        => $user->id,
                'type'           => 'bet',
                'amount'         => $amountCentimes,
                'balance_before' => $balanceBefore,
                'balance_after'  => $wallet->balance - $amountCentimes,
                'status'         => 'completed',
                'reference'      => 'BET-' . $bet->ticket_number,
                'description'    => "Mise du {$draw->draw_date->format('d/m/Y')} — Ticket {$bet->ticket_number}",
                'completed_at'   => now(),
                'meta'           => ['draw_id' => $draw->id, 'bet_id' => $bet->id],
            ]);

            // Mettre à jour le compteur du tirage
            $draw->increment('total_bets_count');
            $draw->increment('total_pool', $amountCentimes);

            return $bet;
        });

        return response()->json([
            'message'       => 'Mise placée avec succès ! 🎰',
            'ticket'        => $bet->ticket_number,
            'amount_fcfa'   => $amountFcfa,
            'draw_date'     => $draw->draw_date->format('d/m/Y'),
            'draw_time'     => '20h00',
            'balance_fcfa'  => $user->fresh()->wallet->balance / 100,
        ], 201);
    }

    /**
     * GET /api/bets
     * Liste des mises de l'utilisateur (paginée).
     */
    public function myBets(Request $request): JsonResponse
    {
        $bets = Bet::where('user_id', $request->user()->id)
            ->with('draw')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn($b) => [
                'ticket'      => $b->ticket_number,
                'amount_fcfa' => $b->amount / 100,
                'status'      => $b->status,
                'draw_date'   => $b->draw->draw_date->format('d/m/Y'),
                'date'        => $b->created_at->format('d/m/Y H:i'),
                'won'         => $b->status === 'won',
            ]);

        return response()->json($bets);
    }

    /**
     * GET /api/bets/today
     * Mise du jour de l'utilisateur connecté.
     */
    public function todayBet(Request $request): JsonResponse
    {
        $draw = $this->drawService->getOrCreateTodayDraw();

        $bet = Bet::where('user_id', $request->user()->id)
            ->where('draw_id', $draw->id)
            ->first();

        if (!$bet) {
            return response()->json(['has_bet' => false, 'draw' => $draw->toPublicArray()]);
        }

        return response()->json([
            'has_bet'     => true,
            'ticket'      => $bet->ticket_number,
            'amount_fcfa' => $bet->amount / 100,
            'status'      => $bet->status,
            'draw'        => $draw->toPublicArray(),
        ]);
    }
}
