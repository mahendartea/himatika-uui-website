<?php

namespace App\Http\Controllers\Sekretaris;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MeetingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Sekretaris/Meetings/Index', [
            'meetings' => Meeting::withCount('attendances')
                ->select('id', 'title', 'agenda', 'meeting_date', 'location')
                ->latest('meeting_date')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'agenda' => ['required', 'string'],
            'meeting_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:150'],
        ]);

        $meeting = Meeting::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::record('meeting.create', $meeting, "Buat jadwal rapat: {$meeting->title}");

        return back()->with('success', 'Jadwal rapat berhasil dibuat.');
    }

    public function show(Meeting $meeting): Response
    {
        $activeUsers = User::where('role', '!=', 'superadmin')
            ->where('is_active', true)
            ->with('division:id,name')
            ->select('id', 'division_id', 'name', 'nim')
            ->orderBy('name')
            ->get();

        return Inertia::render('Sekretaris/Meetings/Show', [
            'meeting' => $meeting->load('attendances:id,meeting_id,user_id,status,note'),
            'users' => $activeUsers,
        ]);
    }

    public function update(Request $request, Meeting $meeting): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'agenda' => ['required', 'string'],
            'meeting_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:150'],
            'notulensi' => ['nullable', 'string'],
        ]);

        $meeting->update($validated);

        ActivityLog::record('meeting.update', $meeting, "Perbarui rapat & notulensi: {$meeting->title}");

        return back()->with('success', 'Data rapat & notulensi berhasil diperbarui.');
    }

    public function destroy(Meeting $meeting): RedirectResponse
    {
        $title = $meeting->title;
        $meeting->delete();

        ActivityLog::record('meeting.delete', $meeting, "Hapus rapat: {$title}");

        return back()->with('success', 'Rapat berhasil dihapus.');
    }
}