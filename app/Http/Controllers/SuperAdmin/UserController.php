<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('SuperAdmin/Users/Index', [
            'users' => User::with('division:id,name')->orderBy('role')->orderBy('name')->get(),
            'divisions' => Division::select('id', 'name', 'slug')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:25', 'unique:users,nim'],
            'name' => ['required', 'string', 'max:150'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'role' => ['required', Rule::in(['kahim', 'wakahim', 'sekben', 'kadiv', 'anggota'])],
            'jabatan_detail' => ['required', 'string', 'max:100'],
            'angkatan' => ['nullable', 'string', 'max:10'],
            'is_public' => ['boolean'],
        ]);

        $plainPassword = $this->generateUniquePassword();

        $user = new User();
        $user->nim = $validated['nim'];
        $user->name = $validated['name'];
        $user->division_id = $validated['division_id'] ?? null;
        $user->role = $validated['role'];
        $user->jabatan_detail = $validated['jabatan_detail'];
        $user->angkatan = $validated['angkatan'] ?? null;
        $user->is_public = $validated['is_public'] ?? true;
        $user->is_active = true;
        $user->password = Hash::make($plainPassword);
        $user->must_change_pass = true;
        $user->save();

        ActivityLog::record('user.create', $user, "Buat akun pengurus: {$user->name} ({$user->nim}) role {$user->role}");

        return back()
            ->with('success', "Akun {$user->name} (NIM: {$user->nim}) berhasil dibuat dengan sandi awal unik.")
            ->with('generated_credential', [
                'action' => 'Pembuatan Akun Baru',
                'name' => $user->name,
                'nim' => $user->nim,
                'password' => $plainPassword,
            ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'superadmin', 403, 'Akun Super Admin utama tidak dapat diubah dari panel ini.');

        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:25', Rule::unique('users', 'nim')->ignore($user->id)],
            'name' => ['required', 'string', 'max:150'],
            'division_id' => ['nullable', 'exists:divisions,id'],
            'role' => ['required', Rule::in(['kahim', 'wakahim', 'sekben', 'kadiv', 'anggota'])],
            'jabatan_detail' => ['required', 'string', 'max:100'],
            'angkatan' => ['nullable', 'string', 'max:10'],
            'is_public' => ['boolean'],
            'reset_to_default' => ['boolean'],
        ]);

        $user->nim = $validated['nim'];
        $user->name = $validated['name'];
        $user->division_id = $validated['division_id'] ?? null;
        $user->role = $validated['role'];
        $user->jabatan_detail = $validated['jabatan_detail'];
        $user->angkatan = $validated['angkatan'] ?? null;
        $user->is_public = $validated['is_public'] ?? $user->is_public;

        $resetNote = '';
        $plainPassword = null;

        if (! empty($validated['reset_to_default'])) {
            $plainPassword = $this->generateUniquePassword();
            $user->password = Hash::make($plainPassword);
            $user->must_change_pass = true;
            $resetNote = ' + reset sandi unik';
        }

        $user->save();

        ActivityLog::record('user.update', $user, "Perbarui akun {$user->name} ({$user->nim}){$resetNote}");

        $redirect = back()->with('success', "Data kepengurusan {$user->name} berhasil diperbarui.");

        if ($plainPassword !== null) {
            $redirect->with('generated_credential', [
                'action' => 'Reset Sandi Pergantian Pengurus',
                'name' => $user->name,
                'nim' => $user->nim,
                'password' => $plainPassword,
            ]);
        }

        return $redirect;
    }

    public function toggleActive(User $user): RedirectResponse
    {
        abort_if($user->role === 'superadmin', 403);

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            $this->invalidateUserSessions($user);
        }

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::record('user.toggle_active', $user, "Akun {$user->name} ({$user->nim}) {$statusText}");

        return back()->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        abort_if($user->role === 'superadmin', 403);

        $plainPassword = $this->generateUniquePassword();

        $user->password = Hash::make($plainPassword);
        $user->must_change_pass = true;
        $user->save();

        $this->invalidateUserSessions($user);

        ActivityLog::record('user.reset_password', $user, "Reset password unik akun {$user->name} ({$user->nim})");

        return back()
            ->with('success', "Password {$user->name} telah di-reset ke sandi acak unik.")
            ->with('generated_credential', [
                'action' => 'Reset Password Akun',
                'name' => $user->name,
                'nim' => $user->nim,
                'password' => $plainPassword,
            ]);
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->role === 'superadmin', 403, 'Akun Super Admin tidak dapat dihapus.');

        $info = "{$user->name} ({$user->nim})";
        $this->invalidateUserSessions($user);
        $user->delete();

        ActivityLog::record('user.delete', $user, "Hapus permanen akun {$info}");

        return back()->with('success', "Akun {$info} berhasil dihapus permanen dari sistem.");
    }

    private function generateUniquePassword(): string
    {
        return Str::password(12, letters: true, numbers: true, symbols: false, spaces: false);
    }

    private function invalidateUserSessions(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->saveQuietly();

        if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
    }
}