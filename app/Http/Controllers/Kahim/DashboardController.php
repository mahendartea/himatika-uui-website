<?php

namespace App\Http\Controllers\Kahim;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Finance;
use App\Models\Meeting;
use App\Models\User;
use App\Models\WorkProgram;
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
        $approvedProker = WorkProgram::where('status', 'approved')->count();$avgProgress = (int) round(WorkProgram::where('status', 'approved')->avg('progress') ?? 0);

        $income = Finance::where('type', 'income')->sum('amount');
        $expense = Finance::where('type', 'expense')->sum('amount');$saldoKas = $income -$expense;

        $recentPendingPrograms = WorkProgram::with('division:id,name')
            ->where('status', 'pending')
            ->select('id', 'division_id', 'title', 'description', 'target_date', 'created_at')
            ->latest()
            ->take(5)
            ->get();

        $upcomingMeetings = Meeting::select('id', 'title', 'meeting_date', 'location')
            ->where('meeting_date', '>=', now()->subDay())
            ->orderBy('meeting_date')
            ->take(4)
            ->get();

        $divisionsSummary = Division::withCount([
            'workPrograms as total_proker',
            'workPrograms as approved_proker' => fn ($q) =>$q->where('status', 'approved'),
        ])->get(['id', 'name']);

        return Inertia::render('Kahim/Dashboard', [
            'stats' => [
                'total_pengurus' => $totalPengurus,
                'pending_proker' => $pendingProker,
                'approved_proker' => $approvedProker,
                'avg_progress' => $avgProgress,
                'saldo_kas' => $saldoKas,
            ],
            'recentPendingPrograms' => $recentPendingPrograms,
            'upcomingMeetings' => $upcomingMeetings,
            'divisionsSummary' => $divisionsSummary,
        ]);
    }
}