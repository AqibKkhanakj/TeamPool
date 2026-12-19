<?php

use App\Http\Controllers\AllocationRunController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::post('/allocation-runs', [AllocationRunController::class, 'store'])->name('admin.allocation-runs.store');
    Route::post('/allocation-runs/{run}/correct', [AllocationRunController::class, 'correct'])->name('admin.allocation-runs.correct');
    Route::get('/pools/{pool}/allocation-runs/current', [AllocationRunController::class, 'current'])->name('admin.pools.allocation-runs.current');
    Route::get('/pools/{pool}/allocation-runs/history', [AllocationRunController::class, 'history'])->name('admin.pools.allocation-runs.history');
});
