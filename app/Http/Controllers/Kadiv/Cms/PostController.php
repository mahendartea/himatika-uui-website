<?php

namespace App\Http\Controllers\Kadiv\Cms;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kadiv/Cms/Posts/Index', [
            'posts' => Post::with('author:id,name')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:berita,pengumuman,artikel'],
            'content' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_published' => ['boolean'],
        ]);

        $path = $request->hasFile('thumbnail')
            ? $request->file('thumbnail')->store('posts', 'public')
            : null;

        $post = Post::create([
            'author_id' => $request->user()->id,
            'title' => $validated['title'],
            'slug' => Str::slug($validated['title']).'-'.Str::random(5),
            'category' => $validated['category'],
            'content' => $validated['content'],
            'thumbnail' => $path,
            'is_published' => $validated['is_published'] ?? true,
        ]);

        ActivityLog::record('cms.post.create', $post, "Publikasi postingan: {$post->title}");

        return back()->with('success', 'Berita/informasi berhasil dipublikasikan ke halaman Welcome.');
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'in:berita,pengumuman,artikel'],
            'content' => ['required', 'string'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_published' => ['boolean'],
        ]);

        if ($request->hasFile('thumbnail')) {
            if ($post->thumbnail) {
                Storage::disk('public')->delete($post->thumbnail);
            }
            $post->thumbnail = $request->file('thumbnail')->store('posts', 'public');
        }

        $post->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'is_published' => $validated['is_published'] ?? $post->is_published,
        ]);

        ActivityLog::record('cms.post.update', $post, "Perbarui postingan: {$post->title}");

        return back()->with('success', 'Postingan berhasil diperbarui.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $title = $post->title;
        if ($post->thumbnail) {
            Storage::disk('public')->delete($post->thumbnail);
        }
        $post->delete();

        ActivityLog::record('cms.post.delete', $post, "Hapus postingan: {$title}");

        return back()->with('success', 'Postingan berhasil dihapus.');
    }
}