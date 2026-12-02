<?php

namespace App\Http\Controllers\Kadiv\Cms;

use App\Http\Controllers\Controller;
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

        Gallery::create([
            'uploaded_by' => $request->user()->id,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
            'image_path' => $path,
        ]);

        return back()->with('success', 'Foto berhasil ditambahkan ke Galeri Welcome.');
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        Storage::disk('public')->delete($gallery->image_path);
        $gallery->delete();

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }
}