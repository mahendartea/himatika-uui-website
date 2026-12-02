<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\SuggestionBox;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function index(): Response
    {
        $roleOrderSql = "CASE role
            WHEN 'kahim' THEN 1
            WHEN 'wakahim' THEN 2
            WHEN 'sekben' THEN 3
            WHEN 'kadiv' THEN 4
            ELSE 5 END";

        // Ambil pengurus aktif & is_public = true (Super Admin otomatis tersaring keluar)
        $divisions = Division::with(['users' => function ($query) use ($roleOrderSql) {
            $query->where('is_active', true)
                ->where('is_public', true)
                ->select('id', 'division_id', 'name', 'nim', 'role', 'jabatan_detail', 'angkatan', 'avatar')
                ->orderByRaw($roleOrderSql);
        }])->get();

        // Pengurus inti BPH jika belum di-assign ke division_id tertentu
        $coreLeaders = User::where('is_active', true)
            ->where('is_public', true)
            ->whereIn('role', ['kahim', 'wakahim', 'sekben'])
            ->select('id', 'division_id', 'name', 'nim', 'role', 'jabatan_detail', 'angkatan', 'avatar')
            ->orderByRaw($roleOrderSql)
            ->get();

        return Inertia::render('Welcome', [
            'divisions' => $divisions,
            'coreLeaders' => $coreLeaders,
            'posts' => Post::where('is_published', true)->latest()->take(6)->get(),
            'events' => Event::latest('event_date')->take(6)->get(),
            'galleries' => Gallery::latest()->take(8)->get(),
            // Jangan kirim NIM/nama lengkap pengirim ke halaman publik.
            'answeredSuggestions' => SuggestionBox::query()
                ->select('id', 'category', 'message', 'reply', 'sender_name', 'created_at', 'updated_at')
                ->whereNotNull('reply')
                ->latest()
                ->take(5)
                ->get(),
            'meta' => [
                'title' => 'HIMATIKA UUI | Himpunan Mahasiswa Informatika',
                'description' => 'Portal resmi HIMATIKA UUI, Universitas Ubudiyah Indonesia. Lihat berita, agenda kegiatan, struktur kepengurusan, galeri, dan kirim aspirasi mahasiswa.',
                'url' => route('welcome'),
            ],
        ]);
    }

    public function showPost(Post $post): Response
    {
        abort_unless($post->is_published, 404);

        return Inertia::render('Public/PostDetail', [
            'post' => $post->load('author:id,name,jabatan_detail'),
            'meta' => [
                'title' => $post->title.' | HIMATIKA UUI',
                'description' => Str::limit(trim(strip_tags($post->content)), 155),
                'type' => 'article',
                'url' => route('public.posts.show', $post->slug),
                'image' => $post->thumbnail
                    ? asset('storage/'.$post->thumbnail)
                    : asset('images/og-default.jpg'),
            ],
        ]);
    }

    public function showEvent(Event $event): Response
    {
        return Inertia::render('Public/EventDetail', [
            'event' => $event->load('division:id,name'),
            'meta' => [
                'title' => $event->title.' | Agenda HIMATIKA UUI',
                'description' => Str::limit(trim(strip_tags($event->description)), 155),
                'type' => 'article',
                'url' => route('public.events.show', $event->slug),
                'image' => $event->banner
                    ? asset('storage/'.$event->banner)
                    : asset('images/og-default.jpg'),
            ],
        ]);
    }

    public function storeSuggestion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sender_name' => ['nullable', 'string', 'max:100'],
            'sender_nim' => ['nullable', 'string', 'max:25'],
            'category' => ['required', 'in:kritik,saran,aspirasi,keluhan'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        SuggestionBox::create([
            'sender_name' => strip_tags($validated['sender_name'] ?? 'Anonim'),
            'sender_nim' => strip_tags($validated['sender_nim'] ?? ''),
            'category' => $validated['category'],
            'message' => strip_tags($validated['message']),
        ]);

        return back()->with('success', 'Terima kasih! Aspirasi/saran kamu berhasil dikirim ke pengurus.');
    }
}