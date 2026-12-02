<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nim' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // Cek apakah NIM terdaftar dan akun aktif sebelum percobaan login
        $user = User::where('nim', $this->input('nim'))->first();

        if ($user && ! $user->is_active) {
            RateLimiter::hit($this->throttleKey(), 300);

            // Hanya beri tahu status akun bila password memang benar, agar
            // penyerang tidak bisa memakai pesan ini untuk menebak NIM valid.
            $message = Hash::check((string) $this->input('password'), $user->password)
                ? 'Akun kepengurusan Anda sedang dinonaktifkan. Hubungi Super Admin.'
                : 'NIM atau password yang Anda masukkan salah.';

            throw ValidationException::withMessages(['nim' => $message]);
        }

        if (! Auth::attempt($this->only('nim', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 300);

            throw ValidationException::withMessages([
                'nim' => 'NIM atau password yang Anda masukkan salah.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'nim' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('nim')).'|'.$this->ip());
    }
}