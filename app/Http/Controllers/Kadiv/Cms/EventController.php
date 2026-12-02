<?php

namespace App\Http\Controllers\Kadiv\Cms;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kadiv/Cms/Events/Index', [
            'events' => Event::with('division:id,name')->latest('event_date')->get(),
            'divisions' => Division::select('id', 'name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'division_id' => ['nullable', 'exists:divisions,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'event_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:150'],
            'registration_link' => ['nullable', 'url', 'max:255'],
            'status' => ['required', 'in:upcoming,ongoing,completed'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $path = $request->hasFile('banner')
            ? $request->file('banner')->store('events', 'public')
            : null;

        Event::create([
            ...$validated,
            'slug' => Str::slug($validated['title']).'-'.Str::random(5),
            'banner' => $path,
        ]);

        return back()->with('success', 'Event berhasil ditambahkan ke halaman Welcome.');
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'division_id' => ['nullable', 'exists:divisions,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'event_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:150'],
            'registration_link' => ['nullable', 'url', 'max:255'],
            'status' => ['required', 'in:upcoming,ongoing,completed'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        // Jangan mass-assign UploadedFile ke kolom banner.
        unset($validated['banner']);

        if ($request->hasFile('banner')) {
            if ($event->banner) {
                Storage::disk('public')->delete($event->banner);
            }
            $validated['banner'] = $request->file('banner')->store('events', 'public');
        }

        $event->update($validated);

        return back()->with('success', 'Data event berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        if ($event->banner) {
            Storage::disk('public')->delete($event->banner);
        }
        $event->delete();

        return back()->with('success', 'Event berhasil dihapus.');
    }
}