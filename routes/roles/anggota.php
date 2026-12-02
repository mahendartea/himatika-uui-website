<?php

use App\Http\Controllers\Anggota\DashboardController;
use App\Http\Controllers\Anggota\MyTaskController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:anggota'])
    ->prefix('anggota')
    ->name('anggota.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::patch('/tasks/{task}/status', [MyTaskController::class, 'updateStatus'])->name('tasks.update-status');
    });