<?php

use App\Http\Controllers\Bendahara\CashDueController;
use App\Http\Controllers\Bendahara\FinanceController;
use App\Http\Controllers\Sekben\DashboardController;
use App\Http\Controllers\Sekretaris\AttendanceController;
use App\Http\Controllers\Sekretaris\DocumentController;
use App\Http\Controllers\Sekretaris\MeetingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:sekben'])
    ->prefix('sekben')
    ->name('sekben.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Modul Kesekretariatan (Rapat, Absensi, Arsip Surat)
        Route::resource('meetings', MeetingController::class)->except(['create', 'edit']);
        Route::post('/meetings/{meeting}/attendances', [AttendanceController::class, 'sync'])->name('meetings.attendances.sync');
        Route::resource('documents', DocumentController::class)->only(['index', 'store', 'destroy']);
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

        // Modul Kebendaharaan (Arus Kas & Iuran Kas Pengurus)
        Route::resource('finances', FinanceController::class)->only(['index', 'store', 'destroy']);
        Route::get('/finances/{finance}/proof', [FinanceController::class, 'proof'])->name('finances.proof');
        Route::get('/cash-dues', [CashDueController::class, 'index'])->name('cash-dues.index');
        Route::post('/cash-dues/generate', [CashDueController::class, 'generateMonthly'])->name('cash-dues.generate');
        Route::patch('/cash-dues/{cashDue}/toggle', [CashDueController::class, 'toggleStatus'])->name('cash-dues.toggle');
    });