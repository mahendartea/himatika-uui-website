<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->header('X-Inertia')) {
                return Inertia::location(route('login'));
            }

            return redirect()->route('login')
                ->with('error', 'Sesi dihentikan karena akun kepengurusan Anda telah dinonaktifkan.');
        }

        if ($user && $user->must_change_pass && ! $request->routeIs('password.force.*') && ! $request->routeIs('logout')) {
            return redirect()->route('password.force.edit');
        }

        return $next($request);
    }
}