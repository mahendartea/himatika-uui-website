<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\CashDue;
use App\Models\Meeting;
use App\Models\ProgramTask;
use App\Models\WorkProgram;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $taskQuery = ProgramTask::with('workProgram:id,title,division_id');

        if (Schema::hasColumn('program_tasks', 'user_id')) {
            $taskQuery->where('user_id', $user->id);
        } elseif (Schema::hasColumn('program_tasks', 'assigned_to')) {
            $taskQuery->where('assigned_to', $user->id);
        } elseif (Schema::hasColumn('program_tasks', 'pic_id')) {
            $taskQuery->where('pic_id', $user->id);
        } else {
            $taskQuery->whereHas('workProgram', function ($q) use ($user) {
                $q->where('division_id', $user->division_id);
            });
        }

        $tasks = $taskQuery->latest()->get();

        $workPrograms = WorkProgram::where('division_id', $user->division_id)
            ->select('id', 'title', 'status', 'progress', 'target_date')
            ->latest()
            ->get();

        $cashDues = CashDue::where('user_id', $user->id)
            ->select('id', 'month', 'year', 'amount', 'status', 'paid_at')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $attendanceTable = (new Meeting)->attendances()->getRelated()->getTable();

        $attendances = Schema::hasTable($attendanceTable)
            ? DB::table($attendanceTable)
                ->join('meetings', "{$attendanceTable}.meeting_id", '=', 'meetings.id')
                ->where("{$attendanceTable}.user_id", $user->id)
                ->select(
                    "{$attendanceTable}.id",
                    "{$attendanceTable}.meeting_id",
                    "{$attendanceTable}.status",
                    "{$attendanceTable}.note",
                    'meetings.title as meeting_title',
                    'meetings.meeting_date'
                )
                ->orderByDesc('meetings.meeting_date')
                ->get()
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'meeting_id' => $row->meeting_id,
                    'status' => $row->status,
                    'note' => $row->note,
                    'meeting' => [
                        'id' => $row->meeting_id,
                        'title' => $row->meeting_title,
                        'meeting_date' => $row->meeting_date,
                    ],
                ])
            : collect();

        return Inertia::render('Anggota/Dashboard', [
            'tasks' => $tasks,
            'workPrograms' => $workPrograms,
            'cashDues' => $cashDues,
            'attendances' => $attendances,
        ]);
    }
}