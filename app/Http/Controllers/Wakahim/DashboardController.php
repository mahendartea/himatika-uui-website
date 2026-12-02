<?php

namespace App\Http\Controllers\Wakahim;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\ProgramTask;
use App\Models\User;
use App\Models\WorkProgram;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $totalPengurus = User::where('role', '!=', 'superadmin')
            ->where('is_active', true)
            ->count();

        $pendingProker = WorkProgram::where('status', 'pending')->count();
        $totalMeetings = Meeting::count();

        $attendanceTable = (new Meeting)->attendances()->getRelated()->getTable();
        $hasAttendanceTable = Schema::hasTable($attendanceTable);

        $totalAlfa = $hasAttendanceTable
            ? DB::table($attendanceTable)->where('status', 'alfa')->count()
            : 0;

        $totalTasks = ProgramTask::count();
        $doneTasks = ProgramTask::where('status', 'done')->count();

        $attendanceCounts = $hasAttendanceTable
            ? DB::table($attendanceTable)
                ->selectRaw("user_id, SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir_count, SUM(CASE WHEN status = 'alfa' THEN 1 ELSE 0 END) as alfa_count")
                ->groupBy('user_id')
                ->get()
                ->keyBy('user_id')
            : collect();

        $topActiveUsers = User::with('division:id,name')
            ->where('role', '!=', 'superadmin')
            ->where('is_active', true)
            ->select('id', 'division_id', 'name', 'nim', 'role')
            ->get()
            ->map(function ($u) use ($attendanceCounts) {
                $stat = $attendanceCounts->get($u->id);
                $u->hadir_count = (int) ($stat->hadir_count ?? 0);
                $u->alfa_count = (int) ($stat->alfa_count ?? 0);
                return $u;
            })
            ->sortByDesc('hadir_count')
            ->take(6)
            ->values();

        return Inertia::render('Wakahim/Dashboard', [
            'stats' => [
                'total_pengurus' => $totalPengurus,
                'pending_proker' => $pendingProker,
                'total_meetings' => $totalMeetings,
                'total_alfa' => $totalAlfa,
                'done_tasks' => $doneTasks,
                'total_tasks' => $totalTasks,
            ],
            'topActiveUsers' => $topActiveUsers,
        ]);
    }
}