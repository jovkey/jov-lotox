<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DrawController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\BetController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\CrashController;
use App\Http\Controllers\Api\DerbyController;

/*
|--------------------------------------------------------------------------
| API Routes — jovlotoX
|--------------------------------------------------------------------------
*/

// ─── Authentification (publique) ──────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);
});

// ─── Pays disponibles ─────────────────────────────────────────────────────────
Route::get('countries', function () {
    return response()->json(require base_path('app/Data/countries.php'));
});

// ─── Données publiques du tirage ──────────────────────────────────────────────
Route::prefix('draws')->group(function () {
    Route::get('today',         [DrawController::class, 'today']);         // Cagnotte temps réel
    Route::get('today/winners', [DrawController::class, 'todayWinners']); // Gagnants affichés (après 20h)
    Route::get('history',       [DrawController::class, 'history']);       // Historique public
});

// ─── Routes protégées (JWT requis) ────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Profil
    Route::get('me',            [AuthController::class, 'me']);
    Route::put('me',            [AuthController::class, 'updateProfile']);
    Route::post('logout',              [AuthController::class, 'logout']);
    Route::post('auth/change-password',[AuthController::class, 'changePassword']);

    // Wallet
    Route::prefix('wallet')->group(function () {
        Route::get('/',            [WalletController::class, 'balance']);
        Route::post('deposit',     [WalletController::class, 'deposit']);      // FedaPay init
        Route::post('withdraw',    [WalletController::class, 'withdraw']);     // Retrait mobile money
        Route::get('transactions', [WalletController::class, 'transactions']); // Historique
        Route::post('fedapay/webhook', [WalletController::class, 'fedapayWebhook']); // Callback FedaPay
    });

    // Mises
    Route::prefix('bets')->group(function () {
        Route::post('/',      [BetController::class, 'placeBet']);   // Placer une mise
        Route::get('/',       [BetController::class, 'myBets']);     // Mes mises
        Route::get('today',   [BetController::class, 'todayBet']);   // Mise du jour
    });

    // Gains personnels
    Route::get('my-wins', [DrawController::class, 'myWins']);

    // IA Features (Oracle, Roast, Flex)
    Route::prefix('ai')->group(function () {
        Route::post('oracle',          [AiController::class, 'oracle']);
        Route::post('roast',           [AiController::class, 'roast']);
        Route::get('flex/{winnerId}',  [AiController::class, 'flex']);
    });

    // ─── Mini-jeux ─────────────────────────────────────────────────────────────

    // jovJet — Crash Game
    Route::prefix('crash')->group(function () {
        Route::get('current',  [CrashController::class, 'current']);
        Route::post('bet',     [CrashController::class, 'bet']);
        Route::post('cashout', [CrashController::class, 'cashout']);
        Route::get('history',  [CrashController::class, 'history']);
    });

    // jovDerby — Horse Race
    Route::prefix('derby')->group(function () {
        Route::get('current', [DerbyController::class, 'current']);
        Route::post('bet',    [DerbyController::class, 'bet']);
        Route::get('history', [DerbyController::class, 'history']);
    });
});
