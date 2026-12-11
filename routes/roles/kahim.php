<?php

use App\Http\Controllers\Kadiv\Cms\EventController;
use App\Http\Controllers\Kadiv\Cms\GalleryController;
use App\Http\Controllers\Kadiv\Cms\PostController;
use App\Http\Controllers\Kadiv\Cms\SuggestionController;
use App\Http\Controllers\Kahim\ApprovalController;
use App\Http\Controllers\Kahim\DashboardController;
use App\Http\Controllers\Kahim\MonitoringController;
use App\Http\Controllers\Kahim\TaskController;
use App\Http\Controllers\Sekretaris\DocumentController;
use App\Http\Controllers\Sekretaris\MeetingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:kahim'])
    ->prefix('kahim')
    ->name('kahim.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::patch('/approvals/{workProgram}', [ApprovalController::class, 'decide'])->name('approvals.decide');

        // Delegasi Tugas Bebas di Luar Proker (ke Kadiv / Anggota)
        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

        // Monitoring Kinerja Pengurus
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

        // Pengajuan & Lihat Rapat (Tanpa Hapus / Ubah Absensi)
        Route::resource('meetings', MeetingController::class)->only(['index', 'store', 'show']);

        // Lihat & Unduh Arsip Surat yang diunggah Sekben (Read-Only)
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');

        // Akses CMS Publik (Tanpa Hapus Permanen)
        Route::prefix('cms')->name('cms.')->group(function () {
            Route::resource('posts', PostController::class)->only(['index', 'store', 'update']);
            Route::resource('events', EventController::class)->only(['index', 'store', 'update']);
            Route::resource('galleries', GalleryController::class)->only(['index', 'store', 'update']);
            Route::get('/suggestions', [SuggestionController::class, 'index'])->name('suggestions.index');
            Route::patch('/suggestions/{suggestion}', [SuggestionController::class, 'reply'])->name('suggestions.reply');
        });
    });