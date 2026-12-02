<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ForcePasswordController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->must_change_pass) {
            return redirect()->route($request->user()->dashboardRouteName());
        }

        return Inertia::render('Auth/ForceChangePassword');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
                function ($attribute, $value, $fail) {
                    if ($value === config('app.default_reset_password')) {
                        $fail('Password baru tidak boleh sama dengan password default sistem.');
                    }
                },
            ],
        ]);

        $user = $request->user();
        $user->password = Hash::make($validated['password']);
        $user->must_change_pass = false;
        $user->save();

        return redirect()->route($user->dashboardRouteName())
            ->with('success', 'Password berhasil diperbarui. Selamat datang di dashboard Anda!');
    }
}