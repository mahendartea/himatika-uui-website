<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            ['name' => 'Badan Pengurus Harian (BPH)', 'slug' => 'bph', 'description' => 'Inti kepemimpinan organisasi (Kahim, Wakahim, Sekretaris, Bendahara).'],
            ['name' => 'Komunikasi dan Informasi (Kominfo)', 'slug' => 'kominfo', 'description' => 'Media kreatif, publikasi, dan pengelolaan sistem informasi himpunan.'],
            ['name' => 'Riset dan Teknologi (Ristek)', 'slug' => 'ristek', 'description' => 'Pengembangan keilmuan informatika, workshop coding, dan kompetisi IT.'],
            ['name' => 'Pengembangan Sumber Daya Mahasiswa (PSDM)', 'slug' => 'psdm', 'description' => 'Kaderisasi, pelatihan kepemimpinan, dan penguatan internal mahasiswa.'],
            ['name' => 'Hubungan Masyarakat (Humas)', 'slug' => 'humas', 'description' => 'Relasi eksternal, kemitraan kampus, dan pengabdian masyarakat.'],
        ];

        foreach ($divisions as $div) {
            DB::table('divisions')->insert(array_merge($div, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }

        $configuredPassword = config('app.superadmin_password');
        $generated = blank($configuredPassword);
        $password = $generated ? Str::password(14, letters: true, numbers: true, symbols: false, spaces: false) : $configuredPassword;

        $admin = new User();
        $admin->forceFill([
            'nim' => '0000000000',
            'division_id' => null,
            'name' => 'Super Admin Sistem',
            'email' => 'admin@himatika.org',
            'password' => Hash::make($password),
            'role' => 'superadmin',
            'jabatan_detail' => 'System Administrator',
            'angkatan' => '2025',
            'is_active' => true,
            'is_public' => false,
            'must_change_pass' => true,
        ])->save();

        if ($generated && $this->command) {
            $this->command->warn("Super Admin dibuat (NIM: 0000000000). Sandi sementara unik: {$password}");
            $this->command->warn('Simpan sandi ini sekarang karena tidak akan ditampilkan ulang.');
        }
    }
}