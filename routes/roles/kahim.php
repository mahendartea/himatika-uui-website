<?php

use App\Http\Controllers\Kadiv\Cms\EventController;
use App\Http\Controllers\Kadiv\Cms\GalleryController;
use App\Http\Controllers\Kadiv\Cms\PostController;
use App\Http\Controllers\Kadiv\Cms\SuggestionController;
use App\Http\Controllers\Kahim\ApprovalController;
use App\Http\Controllers\Kahim\DashboardController;
use App\Http\Controllers\Kahim\MonitoringController;
use App\Http\Controllers\Sekretaris\AttendanceController;
use App\Http\Controllers\Sekretaris\MeetingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:kahim'])
    ->prefix('kahim')
    ->name('kahim.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::patch('/approvals/{workProgram}', [ApprovalController::class, 'decide'])->name('approvals.decide');

        // Monitoring Kinerja Pengurus
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

        // Pengajuan & Manajemen Rapat
        Route::resource('meetings', MeetingController::class)->except(['create', 'edit']);
        Route::post('/meetings/{meeting}/attendances', [AttendanceController::class, 'sync'])->name('meetings.attendances.sync');

        // Akses CMS Publik
        Route::prefix('cms')->name('cms.')->group(function () {
            Route::resource('posts', PostController::class)->except(['create', 'edit', 'show']);
            Route::resource('events', EventController::class)->except(['create', 'edit', 'show']);
            Route::resource('galleries', GalleryController::class)->except(['create', 'edit', 'show']);
            Route::get('/suggestions', [SuggestionController::class, 'index'])->name('suggestions.index');
            Route::patch('/suggestions/{suggestion}', [SuggestionController::class, 'reply'])->name('suggestions.reply');
        });
    });