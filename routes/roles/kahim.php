<?php

use App\Http\Controllers\Kahim\ApprovalController;
use App\Http\Controllers\Kahim\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:kahim'])
    ->prefix('kahim')
    ->name('kahim.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::patch('/approvals/{workProgram}', [ApprovalController::class, 'decide'])->name('approvals.decide');
    });