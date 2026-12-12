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

        // SEC-11 & SEC-13: Ambil pengurus aktif & is_public = true tanpa mengekspos NIM/email
        $divisions = Division::select('id', 'name', 'slug', 'description')
            ->with(['users' => function ($query) use ($roleOrderSql) {
                $query->where('is_active', true)
                    ->where('is_public', true)
                    ->select('id', 'division_id', 'name', 'role', 'jabatan_detail', 'angkatan', 'avatar')
                    ->orderByRaw($roleOrderSql);
            }])
            ->get();

        $coreLeaders = User::where('is_active', true)
            ->where('is_public', true)
            ->whereIn('role', ['kahim', 'wakahim', 'sekben'])
            ->select('id', 'division_id', 'name', 'role', 'jabatan_detail', 'angkatan', 'avatar')
            ->orderByRaw($roleOrderSql)
            ->get();

        return Inertia::render('Welcome', [
            'divisions' => $divisions,
            'coreLeaders' => $coreLeaders,
            'posts' => Post::where('is_published', true)
                ->select('id', 'title', 'slug', 'excerpt', 'thumbnail', 'category', 'published_at', 'created_at')
                ->latest()
                ->take(6)
                ->get(),
            'events' => Event::select('id', 'division_id', 'title', 'slug', 'description', 'event_date', 'location', 'banner', 'status')
                ->latest('event_date')
                ->take(6)
                ->get(),
            'galleries' => Gallery::select('id', 'title', 'caption', 'category', 'image_path', 'created_at')
                ->latest()
                ->take(8)
                ->get(),
            // SEC-12: Jangan kirim NIM maupun nama pengirim aspirasi ke halaman publik
            'answeredSuggestions' => SuggestionBox::query()
                ->select('id', 'category', 'message', 'reply', 'created_at', 'updated_at')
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
            'post' => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'content' => $post->content,
                'thumbnail' => $post->thumbnail,
                'category' => $post->category,
                'published_at' => $post->published_at,
                'created_at' => $post->created_at,
                'author' => $post->author ? [
                    'name' => $post->author->name,
                    'jabatan_detail' => $post->author->jabatan_detail,
                ] : null,
            ],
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
        $event->load('division:id,name');

        return Inertia::render('Public/EventDetail', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'description' => $event->description,
                'event_date' => $event->event_date,
                'location' => $event->location,
                'banner' => $event->banner,
                'status' => $event->status,
                'division' => $event->division ? [
                    'id' => $event->division->id,
                    'name' => $event->division->name,
                ] : null,
            ],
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