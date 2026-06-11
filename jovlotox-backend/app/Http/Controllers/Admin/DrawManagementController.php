<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Draw;
use App\Models\DrawWinner;
use App\Services\DrawService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class DrawManagementController extends Controller
{
    public function __construct(
        private DrawService $drawService,
        private NotificationService $notificationService,
    ) {}

    public function index()
    {
        $draws = Draw::orderByDesc('draw_date')->paginate(20);
        return view('admin.draws.index', compact('draws'));
    }

    public function today()
    {
        $draw = $this->drawService->getOrCreateTodayDraw();
        $draw->load('bets', 'winners');

        $stats = [
            'total_pool_fcfa'   => $draw->total_pool / 100,
            'commission_fcfa'   => $draw->commission_amount / 100,
            'winning_pool_fcfa' => $draw->winning_pool / 100,
            'unit_gain_fcfa'    => $draw->unit_gain / 100,
            'participants'      => $draw->participants_count,
            'bets_count'        => $draw->bets()->count(),
            'commission_rate'   => ($draw->commission_rate * 100) . '%',
        ];

        return view('admin.draws.today', compact('draw', 'stats'));
    }

    public function show(Draw $draw)
    {
        $draw->load('winners.user');

        $realWinners    = $draw->winners()->where('winner_type', 'real')->get();
        $virtualWinners = $draw->winners()->where('winner_type', 'virtual')->get();

        return view('admin.draws.show', compact('draw', 'realWinners', 'virtualWinners'));
    }

    /**
     * Déclenchement manuel de l'annonce du gain (17h00).
     * Normalement automatique via Scheduler.
     */
    public function manualAnnounce(Request $request)
    {
        $draw = Draw::today()->where('status', 'open')->first();

        if (!$draw) {
            return back()->with('error', 'Aucun tirage ouvert aujourd\'hui.');
        }

        try {
            $this->drawService->announceUnitGain($draw);
            $this->notificationService->notifyAnnouncement($draw);

            Log::info('Admin: annonce manuelle', ['admin' => auth('admin')->id()]);

            return back()->with('success',
                "Gain unitaire annoncé : " . number_format($draw->fresh()->unit_gain / 100, 0, ',', ' ') . " FCFA"
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Erreur : ' . $e->getMessage());
        }
    }

    /**
     * Déclenchement manuel du tirage (20h00).
     */
    public function manualExecute(Request $request)
    {
        $request->validate([
            'confirm_code' => 'required|string|in:EXECUTE-DRAW', // Confirmation obligatoire
        ]);

        $draw = Draw::today()->where('status', 'announced')->first();

        if (!$draw) {
            return back()->with('error', 'Le gain doit être annoncé avant d\'exécuter le tirage.');
        }

        try {
            $this->drawService->executeDraw($draw);
            $this->notificationService->notifyDrawResults($draw);

            Log::info('Admin: tirage manuel exécuté', [
                'admin'   => auth('admin')->id(),
                'draw_id' => $draw->id,
            ]);

            return redirect()->route('admin.draws.show', $draw)
                ->with('success', 'Tirage exécuté avec succès. Gains versés aux 10 vrais gagnants.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Erreur critique : ' . $e->getMessage());
        }
    }

    public function winners(Draw $draw)
    {
        $winners = $draw->winners()->orderBy('display_position')->get();
        return view('admin.draws.winners', compact('draw', 'winners'));
    }
}
