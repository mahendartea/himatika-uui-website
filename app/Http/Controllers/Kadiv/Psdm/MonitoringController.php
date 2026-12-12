<?php

namespace App\Http\Controllers\Kadiv\Psdm;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class MonitoringController extends Controller
{
    public function index(): Response
    {
        $members = User::with('division:id,name')
            ->where('is_active', true)
            ->where('role', '!=', 'superadmin')
            ->withCount([
                'tasks as total_tasks',
                'tasks as done_tasks' => fn ($q) => $q->where('status', 'done'),
                'attendances as total_meetings',
                'attendances as hadir_meetings' => fn ($q) => $q->where('status', 'hadir'),
            ])
            ->orderBy('division_id')
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                $taskScore = $u->total_tasks > 0 ? ($u->done_tasks / $u->total_tasks) * 100 : 100;
                $attendScore = $u->total_meetings > 0 ? ($u->hadir_meetings / $u->total_meetings) * 100 : 100;

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'nim' => $u->nim,
                    'angkatan' => $u->angkatan,
                    'role' => $u->role,
                    'jabatan_detail' => $u->jabatan_detail,
                    'division' => $u->division?->name ?? '-',
                    'total_tasks' => $u->total_tasks,
                    'done_tasks' => $u->done_tasks,
                    'total_meetings' => $u->total_meetings,
                    'hadir_meetings' => $u->hadir_meetings,
                    'activity_score' => (int) round(($taskScore * 0.5) + ($attendScore * 0.5)),
                ];
            });

        return Inertia::render('Kadiv/Psdm/Monitoring', [
            'members' => $members,
        ]);
    }
}