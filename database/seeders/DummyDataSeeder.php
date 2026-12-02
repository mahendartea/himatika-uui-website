<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Gallery;
use App\Models\News;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // Admin Dummy
        $admin = User::firstOrNew(['nim' => '240101001']);
        $admin->forceFill([
            'name' => 'Admin HIMATIKA',
            'email' => 'admin@himatika.test',
            'password' => Hash::make('password'),
            'role' => 'superadmin',
            'must_change_pass' => false,
        ])->save();

        // Berita Dummy
        News::firstOrCreate(
            ['slug' => 'workshop-web-development-modern-2026'],
            [
                'title' => 'Workshop Web Development Modern 2026',
                'category' => 'kegiatan',
                'content' => 'HIMATIKA sukses menggelar workshop web dev menggunakan Laravel dan Inertia.js.',
                'author_id' => $admin->id,
                'published_at' => now(),
            ]
        );

        // Event Dummy
        Event::firstOrCreate(
            ['slug' => 'informatics-competition-2026'],
            [
                'title' => 'Informatics Competition 2026',
                'description' => 'Lomba koding dan UI/UX desain antar mahasiswa Informatika.',
                'location' => 'Aula Utama Kampus',
                'event_date' => now()->addDays(7),
                'status' => 'upcoming',
            ]
        );

        // Galeri Dummy
        Gallery::firstOrCreate(
            ['title' => 'Foto Bersama Pengurus HIMATIKA'],
            [
                'image_path' => 'https://via.placeholder.com/600x400',
                'caption' => 'Pelantikan Pengurus',
                'event_date' => now()->subMonth()->toDateString(),
                'uploaded_by' => $admin->id,
            ]
        );
    }
}