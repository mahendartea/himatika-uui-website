<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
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
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
                function ($attribute, $value, $fail) use ($user) {
                    if (Hash::check($value, $user->password)) {
                        $fail('Password baru tidak boleh sama dengan password sementara saat ini.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Masukkan password sementara saat ini.',
            'current_password.current_password' => 'Password sementara saat ini tidak sesuai.',
        ]);

        $user->password = Hash::make($validated['password']);
        $user->must_change_pass = false;
        $user->save();

        $request->session()->regenerate();

        ActivityLog::record('auth.force_password_changed', $user, "Pengurus {$user->name} ({$user->nim}) menyelesaikan penggantian password wajib");

        return redirect()->route($user->dashboardRouteName())
            ->with('success', 'Password berhasil diperbarui. Selamat datang di dashboard Anda!');
    }
}