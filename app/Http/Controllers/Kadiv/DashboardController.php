<?php

namespace App\Http\Controllers\Kadiv;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\ProgramTask;
use App\Models\SuggestionBox;
use App\Models\User;
use App\Models\WorkProgram;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user =$request->user()->loadMissing('division:id,name,slug');
        $divisionId =$user->division_id;

        $programs = WorkProgram::withCount([
            'tasks as total_tasks',
            'tasks as done_tasks' => fn ($q) =>$q->where('status', 'done'),
        ])
            ->where('division_id', $divisionId)
            ->select('id', 'title', 'description', 'status', 'progress', 'target_date')
            ->latest()
            ->get();

        $members = User::where('division_id',$divisionId)
            ->where('is_active', true)
            ->withCount([
                'tasks as total_tasks',
                'tasks as done_tasks' => fn ($q) =>$q->where('status', 'done'),
            ])
            ->select('id', 'name', 'nim', 'role', 'jabatan_detail')
            ->orderBy('name')
            ->get();

        $taskStats = [
            'total' => ProgramTask::whereHas('workProgram', fn ($q) => $q->where('division_id',$divisionId))->count(),
            'done' => ProgramTask::where('status', 'done')
                ->whereHas('workProgram', fn ($q) => $q->where('division_id',$divisionId))
                ->count(),
        ];

        $incomingTasks = ProgramTask::with('assigner:id,name')
            ->where('assigned_to_user_id', $user->id)
            ->orderBy('deadline')
            ->latest()
            ->get();

        $cmsStats = null;
        if ($user->isKominfo()) {$cmsStats = [
                'posts' => Post::count(),
                'events' => Event::count(),
                'galleries' => Gallery::count(),
                'unreplied_suggestions' => SuggestionBox::whereNull('reply')->count(),
            ];
        }

        return Inertia::render('Kadiv/Dashboard', [
            'programs' => $programs,
            'members' => $members,
            'taskStats' => $taskStats,
            'incomingTasks' => $incomingTasks,
            'cmsStats' => $cmsStats,
        ]);
    }
}