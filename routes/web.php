<?php

use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Controllers\Public\WelcomeController;
use Illuminate\Support\Facades\Route;

// SEO: sitemap dinamis (memakai APP_URL)
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Halaman Welcome Publik (Navbar: Home, About, Information, Member, Events, Kotak Saran, Galeri)
Route::get('/', [WelcomeController::class, 'index'])->name('welcome');
Route::get('/information/{post:slug}', [WelcomeController::class, 'showPost'])->name('public.posts.show');
Route::get('/events/{event:slug}', [WelcomeController::class, 'showEvent'])->name('public.events.show');
Route::post('/kotak-saran', [WelcomeController::class, 'storeSuggestion'])
    ->middleware('throttle:5,1') // Anti-spam kotak saran: maksimal 5 kiriman per menit
    ->name('public.suggestions.store');

// Upload & Hapus Foto Profil (Semua Role Pengurus)
Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::post('/profile/photo', [ProfilePhotoController::class, 'update'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/roles/superadmin.php';
require __DIR__.'/roles/kahim.php';
require __DIR__.'/roles/wakahim.php';
require __DIR__.'/roles/sekben.php';
require __DIR__.'/roles/kadiv.php';
require __DIR__.'/roles/anggota.php';