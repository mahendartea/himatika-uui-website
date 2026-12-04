<?php

namespace App\Http\Controllers\Sekretaris;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function sync(Request $request, Meeting $meeting): RedirectResponse
    {
        $validated = $request->validate([
            'attendances' => ['required', 'array'],
            'attendances.*.user_id' => [
                'required',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('is_active', 1)
                    ->where('role', '!=', 'superadmin'),
            ],
            'attendances.*.status' => ['required', 'in:hadir,izin,sakit,alfa'],
            'attendances.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated['attendances'] as $row) {
            MeetingAttendance::updateOrCreate(
                ['meeting_id' => $meeting->id, 'user_id' => $row['user_id']],
                ['status' => $row['status'], 'note' => $row['note'] ?? null]
            );
        }

        $count = count($validated['attendances']);
        ActivityLog::record('meeting.attendance.sync', $meeting, "Simpan presensi rapat '{$meeting->title}' ({$count} pengurus)");

        return back()->with('success', 'Rekap absensi rapat berhasil disimpan.');
    }
}