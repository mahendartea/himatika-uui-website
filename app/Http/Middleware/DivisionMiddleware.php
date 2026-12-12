<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DivisionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$slugs): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== 'kadiv') {
            abort(403, 'Akses khusus Kepala Divisi.');
        }

        $userSlug = strtolower((string) $user->division?->slug);
        $allowed = array_map('strtolower', $slugs);

        if (! in_array($userSlug, $allowed, true)) {
            abort(403, 'Anda tidak memiliki akses ke modul divisi ini.');
        }

        return $next($request);
    }
}