<?php

use App\Http\Controllers\Wakahim\ApprovalController;
use App\Http\Controllers\Wakahim\DashboardController;
use App\Http\Controllers\Wakahim\EvaluationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:wakahim'])
    ->prefix('wakahim')
    ->name('wakahim.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::patch('/approvals/{workProgram}', [ApprovalController::class, 'decide'])->name('approvals.decide');
        Route::get('/evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');
    });