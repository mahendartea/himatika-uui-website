<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\ProgramTask;
use App\Models\SuggestionBox;
use App\Models\User;
use App\Models\WorkProgram;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_generates_unique_passwords_per_user_and_logs_activity(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'nim' => '0000000000']);
        $division = Division::create(['name' => 'Ristek', 'slug' => 'ristek', 'description' => 'Divisi Ristek']);

        $this->actingAs($admin)->post(route('superadmin.users.store'), [
            'nim' => '230590304001',
            'name' => 'Pengurus Satu',
            'division_id' => $division->id,
            'role' => 'anggota',
            'jabatan_detail' => 'Staf Ristek',
            'angkatan' => '2025',
            'is_public' => true,
        ])->assertSessionHas('generated_credential');

        $firstPlain = session('generated_credential.password');

        $this->actingAs($admin)->post(route('superadmin.users.store'), [
            'nim' => '230590304002',
            'name' => 'Pengurus Dua',
            'division_id' => $division->id,
            'role' => 'anggota',
            'jabatan_detail' => 'Staf Ristek',
            'angkatan' => '2025',
            'is_public' => true,
        ])->assertSessionHas('generated_credential');

        $secondPlain = session('generated_credential.password');

        $this->assertNotEmpty($firstPlain);
        $this->assertNotEquals($firstPlain, $secondPlain);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.create']);
    }

    public function test_user_must_verify_temporary_password_before_setting_new_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('TempPass1234'),
            'must_change_pass' => true,
        ]);

        // Diblokir dari dashboard sebelum ganti password
        $this->actingAs($user)
            ->get(route('anggota.dashboard'))
            ->assertRedirect(route('password.force.edit'));

        // Gagal jika sandi sementara saat ini salah
        $this->actingAs($user)
            ->put(route('password.force.update'), [
                'current_password' => 'SalahPass999',
                'password' => 'SandiBaru2026',
                'password_confirmation' => 'SandiBaru2026',
            ])
            ->assertSessionHasErrors('current_password');

        // Berhasil jika sandi sementara saat ini benar
        $this->actingAs($user)
            ->put(route('password.force.update'), [
                'current_password' => 'TempPass1234',
                'password' => 'SandiBaru2026',
                'password_confirmation' => 'SandiBaru2026',
            ])
            ->assertRedirect(route('anggota.dashboard'));

        $this->assertFalse($user->fresh()->must_change_pass);
    }

    public function test_deactivated_user_is_logged_out_immediately_on_next_request(): void
    {
        $user = User::factory()->create([
            'role' => 'anggota',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('anggota.dashboard'))
            ->assertOk();

        // Nonaktifkan akun di tengah sesi berjalan
        $user->is_active = false;
        $user->save();

        $this->actingAs($user)
            ->get(route('anggota.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_kadiv_cannot_assign_tasks_cross_division_or_to_inactive_members(): void
    {
        $divA = Division::create(['name' => 'Divisi A', 'slug' => 'div-a', 'description' => 'A']);
        $divB = Division::create(['name' => 'Divisi B', 'slug' => 'div-b', 'description' => 'B']);

        $kadivA = User::factory()->create(['role' => 'kadiv', 'division_id' => $divA->id]);
        $memberB = User::factory()->create(['role' => 'anggota', 'division_id' => $divB->id, 'is_active' => true]);
        $inactiveMemberA = User::factory()->create(['role' => 'anggota', 'division_id' => $divA->id, 'is_active' => false]);

        $program = WorkProgram::create([
            'division_id' => $divA->id,
            'pic_user_id' => $kadivA->id,
            'title' => 'Proker Divisi A',
            'description' => 'Deskripsi proker',
            'target_date' => now()->addMonth()->toDateString(),
            'progress' => 0,
        ]);

        // Ditolak jika lintas divisi
        $this->actingAs($kadivA)
            ->post(route('kadiv.programs.tasks.store', $program), [
                'assigned_to_user_id' => $memberB->id,
                'task_name' => 'Tugas Lintas Divisi',
                'deadline' => now()->addWeek()->toDateString(),
            ])
            ->assertForbidden();

        // Ditolak jika akun anggota nonaktif
        $this->actingAs($kadivA)
            ->post(route('kadiv.programs.tasks.store', $program), [
                'assigned_to_user_id' => $inactiveMemberA->id,
                'task_name' => 'Tugas Akun Nonaktif',
                'deadline' => now()->addWeek()->toDateString(),
            ])
            ->assertForbidden();
    }

    public function test_anggota_cannot_modify_another_members_task_idor(): void
    {
        $owner = User::factory()->create(['role' => 'anggota']);
        $other = User::factory()->create(['role' => 'anggota']);

        $task = new ProgramTask();
        $task->assigned_to_user_id = $owner->id;
        $task->task_name = 'Tugas Milik Owner';
        $task->deadline = now()->addDays(5)->toDateString();
        $task->status = 'todo';
        $task->save();

        $this->actingAs($other)
            ->patch(route('anggota.tasks.update-status', $task), [
                'status' => 'done',
            ])
            ->assertForbidden();

        $this->assertEquals('todo', $task->fresh()->status);
    }

    public function test_mass_assignment_blocks_sensitive_columns(): void
    {
        $user = new User();
        $user->fill([
            'name' => 'Tester',
            'role' => 'superadmin',
            'is_active' => false,
            'must_change_pass' => false,
        ]);

        $this->assertNull($user->role);
        $this->assertNull($user->is_active);
        $this->assertNull($user->must_change_pass);

        $task = new ProgramTask();
        $task->fill([
            'work_program_id' => 999,
            'assigned_by_user_id' => 999,
            'task_name' => 'Tugas Valid',
        ]);

        $this->assertNull($task->work_program_id);
        $this->assertNull($task->assigned_by_user_id);
    }

    public function test_public_welcome_page_minimizes_data_and_hides_nim_and_sender_names(): void
    {
        $division = Division::create(['name' => 'Kominfo', 'slug' => 'kominfo', 'description' => 'Media']);

        User::factory()->create([
            'nim' => '230590309999',
            'name' => 'Ketua Divisi Kominfo',
            'role' => 'kadiv',
            'division_id' => $division->id,
            'is_active' => true,
            'is_public' => true,
        ]);

        SuggestionBox::create([
            'sender_name' => 'Mahasiswa Rahasia',
            'sender_nim' => '230590308888',
            'category' => 'aspirasi',
            'message' => 'Mohon tambah jadwal workshop keamanan web.',
            'reply' => 'Terima kasih, akan diagendakan bulan depan.',
        ]);

        $this->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->missing('divisions.0.users.0.nim')
                ->missing('answeredSuggestions.0.sender_name')
                ->missing('answeredSuggestions.0.sender_nim')
            );
    }
}