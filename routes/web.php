<?php

use App\Http\Controllers\AllocationPageController;
use App\Http\Controllers\AllocationRunController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\ContributionPageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FanContributionController;
use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::post('/webhooks/payments', [PaymentWebhookController::class, 'store'])
    ->middleware(['throttle:payment-webhooks', 'webhook.signature'])
    ->name('webhooks.payments');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/contributions', [ContributionPageController::class, 'index'])->name('contributions.index');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'fan'])->get('/my-contributions', [FanContributionController::class, 'index'])
    ->name('my-contributions');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/allocations', [AllocationPageController::class, 'index'])->name('allocations.index');

    Route::prefix('admin')->group(function () {
        Route::post('/allocation-runs', [AllocationRunController::class, 'store'])->name('admin.allocation-runs.store');
        Route::post('/allocation-runs/{run}/correct', [AllocationRunController::class, 'correct'])->name('admin.allocation-runs.correct');
        Route::get('/pools/{pool}/allocation-runs/current', [AllocationRunController::class, 'current'])->name('admin.pools.allocation-runs.current');
        Route::get('/pools/{pool}/allocation-runs/history', [AllocationRunController::class, 'history'])->name('admin.pools.allocation-runs.history');
    });
});
