<?php

namespace App\Http\Controllers\Kahim;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    public function index(): Response
    {
        $members = User::where('role', '!=', 'superadmin')
            ->where('is_active', true)
            ->with('division:id,name')
            ->withCount([
                'tasks as total_tasks',
                'tasks as completed_tasks' => fn ($q) => $q->where('status', 'completed'),
                'workPrograms as pic_proker_count',
                'attendances as total_meetings',
                'attendances as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
                'attendances as alfa_count' => fn ($q) => $q->where('status', 'alfa'),
                'cashDues as total_dues',
                'cashDues as paid_dues' => fn ($q) => $q->where('status', 'paid'),
            ])
            ->orderBy('division_id')
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                $taskRate = $u->total_tasks > 0 ? round(($u->completed_tasks / $u->total_tasks) * 100) : null;
                $attendanceRate = $u->total_meetings > 0 ? round(($u->hadir_count / $u->total_meetings) * 100) : null;
                $duesRate = $u->total_dues > 0 ? round(($u->paid_dues / $u->total_dues) * 100) : null;

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'nim' => $u->nim,
                    'role' => $u->role,
                    'jabatan_detail' => $u->jabatan_detail,
                    'division_id' => $u->division_id,
                    'division_name' => $u->division?->name ?? 'BPH / Non-Divisi',
                    'pic_proker_count' => $u->pic_proker_count,
                    'total_tasks' => $u->total_tasks,
                    'completed_tasks' => $u->completed_tasks,
                    'task_rate' => $taskRate,
                    'total_meetings' => $u->total_meetings,
                    'hadir_count' => $u->hadir_count,
                    'alfa_count' => $u->alfa_count,
                    'attendance_rate' => $attendanceRate,
                    'total_dues' => $u->total_dues,
                    'paid_dues' => $u->paid_dues,
                    'dues_rate' => $duesRate,
                ];
            });

        return Inertia::render('Kahim/Monitoring/Index', [
            'members' => $members,
            'divisions' => Division::select('id', 'name')->orderBy('name')->get(),
        ]);
    }
}