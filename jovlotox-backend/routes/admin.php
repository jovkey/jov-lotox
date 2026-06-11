<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CarouselController;
use App\Http\Controllers\Admin\VirtualUserController;
use App\Http\Controllers\Admin\DrawManagementController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WalletManagementController;

/*
|--------------------------------------------------------------------------
| Routes Admin — Panel Back-Office jovlotoX
|
| Préfixe   : /x9-admin  (URL masquée, non devinable)
| Middleware : AdminAuth (guard 'admin')
| Sous-domaine optionnel : admin.jovlotox.com
|--------------------------------------------------------------------------
*/

Route::prefix('x9-admin')->name('admin.')->group(function () {

    // ─── Auth (publique dans ce groupe) ───────────────────────────────────────
    Route::middleware('guest:admin')->group(function () {
        Route::get('login',  [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AdminAuthController::class, 'login'])->name('login.post');
    });

    // ─── Routes protégées ─────────────────────────────────────────────────────
    Route::middleware('admin.auth')->group(function () {

        Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Dashboard principal
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('stats/realtime', [DashboardController::class, 'realtimeStats'])->name('stats.realtime');

        // ── Carrousel d'onboarding ────────────────────────────────────────────
        Route::prefix('carousel')->name('carousel.')->middleware('admin.auth:carousel')->group(function () {
            Route::get('/',             [CarouselController::class, 'index'])->name('index');
            Route::get('/create',       [CarouselController::class, 'create'])->name('create');
            Route::post('/',            [CarouselController::class, 'store'])->name('store');
            Route::get('/{item}/edit',  [CarouselController::class, 'edit'])->name('edit');
            Route::put('/{item}',       [CarouselController::class, 'update'])->name('update');
            Route::delete('/{item}',    [CarouselController::class, 'destroy'])->name('destroy');
            Route::post('/reorder',     [CarouselController::class, 'reorder'])->name('reorder');
            Route::patch('/{item}/toggle', [CarouselController::class, 'toggle'])->name('toggle');
        });

        // ── Profils virtuels (faux gagnants) ──────────────────────────────────
        Route::prefix('virtual-users')->name('virtual.')->middleware('admin.auth:virtual_users')->group(function () {
            Route::get('/',            [VirtualUserController::class, 'index'])->name('index');
            Route::get('/create',      [VirtualUserController::class, 'create'])->name('create');
            Route::post('/',           [VirtualUserController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [VirtualUserController::class, 'edit'])->name('edit');
            Route::put('/{user}',      [VirtualUserController::class, 'update'])->name('update');
            Route::delete('/{user}',   [VirtualUserController::class, 'destroy'])->name('destroy');
            Route::post('/bulk-import',[VirtualUserController::class, 'bulkImport'])->name('bulk_import');
        });

        // ── Gestion des tirages ───────────────────────────────────────────────
        Route::prefix('draws')->name('draws.')->middleware('admin.auth:draws')->group(function () {
            Route::get('/',                  [DrawManagementController::class, 'index'])->name('index');
            Route::get('/today',             [DrawManagementController::class, 'today'])->name('today');
            Route::get('/{draw}',            [DrawManagementController::class, 'show'])->name('show');
            Route::post('/announce',         [DrawManagementController::class, 'manualAnnounce'])->name('announce');
            Route::post('/execute',          [DrawManagementController::class, 'manualExecute'])->name('execute');
            Route::get('/{draw}/winners',    [DrawManagementController::class, 'winners'])->name('winners');
        });

        // ── Gestion des utilisateurs réels ────────────────────────────────────
        Route::prefix('users')->name('users.')->middleware('admin.auth:users')->group(function () {
            Route::get('/',             [UserManagementController::class, 'index'])->name('index');
            Route::get('/{user}',       [UserManagementController::class, 'show'])->name('show');
            Route::patch('/{user}/ban', [UserManagementController::class, 'ban'])->name('ban');
            Route::patch('/{user}/unban',[UserManagementController::class, 'unban'])->name('unban');
        });

        // ── Gestion des wallets ───────────────────────────────────────────────
        Route::prefix('wallets')->name('wallets.')->middleware('admin.auth:wallets')->group(function () {
            Route::get('/',                      [WalletManagementController::class, 'index'])->name('index');
            Route::get('/{wallet}',              [WalletManagementController::class, 'show'])->name('show');
            Route::post('/{wallet}/credit',      [WalletManagementController::class, 'credit'])->name('credit');
            Route::post('/{wallet}/debit',       [WalletManagementController::class, 'debit'])->name('debit');
            Route::get('/transactions',          [WalletManagementController::class, 'transactions'])->name('transactions');
            Route::get('/withdrawals/pending',   [WalletManagementController::class, 'pendingWithdrawals'])->name('withdrawals');
        });
    });
});
