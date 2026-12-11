<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request): HttpResponse
    {
        $request->authenticate();

        // Regenerate session ID dan hapus sisa url.intended agar tidak nyasar lintas role
        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        $user = $request->user();

        $target = $user->must_change_pass
            ? route('password.force.edit')
            : route($user->dashboardRouteName());

        return Inertia::location($target);
    }

    public function destroy(Request $request): HttpResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(url('/'));
    }
}