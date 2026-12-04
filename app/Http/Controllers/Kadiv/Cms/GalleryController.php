<?php

namespace App\Http\Controllers\Kadiv\Cms;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Gallery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kadiv/Cms/Galleries/Index', [
            'galleries' => Gallery::latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'caption' => ['nullable', 'string', 'max:255'],
            'event_date' => ['nullable', 'date'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $path = $request->file('image')->store('galleries', 'public');

        $gallery = Gallery::create([
            'uploaded_by' => $request->user()->id,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
            'image_path' => $path,
        ]);

        ActivityLog::record('cms.gallery.create', $gallery, "Upload foto galeri: {$gallery->title}");

        return back()->with('success', 'Foto berhasil ditambahkan ke Galeri Welcome.');
    }

    public function update(Request $request, Gallery $gallery): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'caption' => ['nullable', 'string', 'max:255'],
            'event_date' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        if ($request->hasFile('image')) {
            Storage::disk('public')->delete($gallery->image_path);
            $gallery->image_path = $request->file('image')->store('galleries', 'public');
        }

        $gallery->update([
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
        ]);

        ActivityLog::record('cms.gallery.update', $gallery, "Perbarui foto galeri: {$gallery->title}");

        return back()->with('success', 'Data foto galeri berhasil diperbarui.');
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        $title = $gallery->title;
        Storage::disk('public')->delete($gallery->image_path);
        $gallery->delete();

        ActivityLog::record('cms.gallery.delete', $gallery, "Hapus foto galeri: {$title}");

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }
}