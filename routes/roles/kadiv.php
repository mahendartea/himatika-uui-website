<?php

use App\Http\Controllers\Kadiv\Cms\EventController;
use App\Http\Controllers\Kadiv\Cms\GalleryController;
use App\Http\Controllers\Kadiv\Cms\PostController;
use App\Http\Controllers\Kadiv\Cms\SuggestionController;
use App\Http\Controllers\Kadiv\DashboardController;
use App\Http\Controllers\Kadiv\Humas\PartnerController;
use App\Http\Controllers\Kadiv\Minbak\TalentController;
use App\Http\Controllers\Kadiv\Psdm\MonitoringController as PsdmMonitoringController;
use App\Http\Controllers\Kadiv\Ristek\ProjectController;
use App\Http\Controllers\Kadiv\TaskController;
use App\Http\Controllers\Kadiv\WorkProgramController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'password.changed', 'role:kadiv'])
    ->prefix('kadiv')
    ->name('kadiv.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('programs', WorkProgramController::class)->except(['create', 'edit', 'show']);
        Route::post('/programs/{workProgram}/tasks', [TaskController::class, 'store'])->name('programs.tasks.store');
        Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update-status');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

        // Grup CMS Halaman Welcome — Eksklusif Kadiv Kominfo
        Route::middleware('kominfo')->prefix('cms')->name('cms.')->group(function () {
            Route::resource('posts', PostController::class)->except(['create', 'edit', 'show']);
            Route::resource('events', EventController::class)->except(['create', 'edit', 'show']);
            Route::resource('galleries', GalleryController::class)->except(['create', 'edit', 'show']);
            Route::get('/suggestions', [SuggestionController::class, 'index'])->name('suggestions.index');
            Route::patch('/suggestions/{suggestion}', [SuggestionController::class, 'reply'])->name('suggestions.reply');
        });

        // Eksklusif Kadiv Ristek
        Route::middleware('division:ristek')->prefix('ristek')->name('ristek.')->group(function () {
            Route::resource('projects', ProjectController::class)->except(['create', 'edit', 'show']);
        });

        // Eksklusif Kadiv PSDM
        Route::middleware('division:psdm')->prefix('psdm')->name('psdm.')->group(function () {
            Route::get('/monitoring', [PsdmMonitoringController::class, 'index'])->name('monitoring.index');
        });

        // Eksklusif Kadiv Humas
        Route::middleware('division:humas')->prefix('humas')->name('humas.')->group(function () {
            Route::resource('partners', PartnerController::class)->except(['create', 'edit', 'show']);
        });

        // Eksklusif Kadiv Minat & Bakat
        Route::middleware('division:minbak,minat-dan-bakat,minat-dan-bakat-minbak')->prefix('minbak')->name('minbak.')->group(function () {
            Route::resource('talents', TalentController::class)->except(['create', 'edit', 'show']);
        });
    });