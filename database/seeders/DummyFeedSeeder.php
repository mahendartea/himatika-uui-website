<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DummyFeedSeeder extends Seeder
{
    public function run(): void
    {
        // User Anggota Dummy
        $mahasiswa = User::firstOrNew(['nim' => '240101002']);
        $mahasiswa->forceFill([
            'name' => 'Budi Pratama',
            'email' => 'budi@student.himatika.test',
            'password' => Hash::make('password'),
            'role' => 'anggota',
            'must_change_pass' => false,
        ])->save();

        $admin = User::first();

        if ($admin) {
            // Post Dummy
            $post = Post::firstOrCreate(
                ['slug' => 'rekomendasi-belajar-laravel-inertia-vue'],
                [
                    'author_id' => $mahasiswa->id,
                    'title' => 'Rekomendasi Belajar Laravel + Inertia Vue',
                    'category' => 'artikel',
                    'content' => 'Ada yang punya rekomendasi tempat belajar Laravel + Inertia Vue yang asik ga lek? Lagi garap project himpunan nih!',
                    'is_published' => true,
                ]
            );

            // Comment Dummy
            Comment::firstOrCreate([
                'post_id' => $post->id,
                'user_id' => $admin->id,
                'comment' => 'Semangat bro! Coba cek dokumentasi resmi Laravel Breeze + Inertia, udah lengkap banget.',
            ]);

            // Like Dummy
            Like::firstOrCreate([
                'post_id' => $post->id,
                'user_id' => $admin->id,
            ]);
        }
    }
}