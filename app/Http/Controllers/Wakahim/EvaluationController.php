<?php

namespace App\Http\Controllers\Wakahim;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class EvaluationController extends Controller
{
    public function index(): Response
    {
        $members = User::where('role', '!=', 'superadmin')
            ->where('is_active', true)
            ->with('division:id,name')
            ->withCount([
                'attendances as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
                'attendances as alfa_count' => fn ($q) => $q->where('status', 'alfa'),
                'tasks as done_tasks_count' => fn ($q) => $q->where('status', 'done'),
            ])
            ->get();

        return Inertia::render('Wakahim/Evaluations/Index', [
            'members' => $members,
        ]);
    }
}