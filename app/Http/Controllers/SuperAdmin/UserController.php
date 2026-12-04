<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
            'defaultPasswordHint' => 'Password awal & reset otomatis menggunakan konfigurasi baku sistem.',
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

        $user = new User();
        $user->nim = $validated['nim'];
        $user->name = $validated['name'];
        $user->division_id = $validated['division_id'] ?? null;
        $user->role = $validated['role'];
        $user->jabatan_detail = $validated['jabatan_detail'];
        $user->angkatan = $validated['angkatan'] ?? null;
        $user->is_public = $validated['is_public'] ?? true;
        $user->is_active = true;
        $user->password = Hash::make(config('app.default_reset_password'));
        $user->must_change_pass = true;
        $user->save();

        ActivityLog::record('user.create', $user, "Buat akun pengurus: {$user->name} ({$user->nim}) role {$user->role}");

        return back()->with('success', "Akun {$user->name} (NIM: {$user->nim}) berhasil dibuat dengan password baku.");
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
        if (! empty($validated['reset_to_default'])) {
            $user->password = Hash::make(config('app.default_reset_password'));
            $user->must_change_pass = true;
            $resetNote = ' + reset password default';
        }

        $user->save();

        ActivityLog::record('user.update', $user, "Perbarui akun {$user->name} ({$user->nim}){$resetNote}");

        return back()->with('success', "Data kepengurusan {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        abort_if($user->role === 'superadmin', 403);

        $user->is_active = ! $user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::record('user.toggle_active', $user, "Akun {$user->name} ({$user->nim}) {$statusText}");

        return back()->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }

    public function resetPassword(User $user): RedirectResponse
    {
        abort_if($user->role === 'superadmin', 403);

        $user->password = Hash::make(config('app.default_reset_password'));
        $user->must_change_pass = true;
        $user->save();

        ActivityLog::record('user.reset_password', $user, "Reset password akun {$user->name} ({$user->nim})");

        return back()->with('success', "Password {$user->name} telah di-reset ke password baku sistem.");
    }

    public function destroy(User $user): RedirectResponse
    {
        abort_if($user->role === 'superadmin', 403, 'Akun Super Admin tidak dapat dihapus.');

        $info = "{$user->name} ({$user->nim})";
        $user->delete();

        ActivityLog::record('user.delete', $user, "Hapus permanen akun {$info}");

        return back()->with('success', "Akun {$info} berhasil dihapus permanen dari sistem.");
    }
}