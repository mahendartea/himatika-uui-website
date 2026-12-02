<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KominfoMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isKominfo()) {
            abort(403, 'Akses ditolak: Fitur CMS Halaman Utama khusus untuk Kepala Divisi Kominfo.');
        }

        return $next($request);
    }
}