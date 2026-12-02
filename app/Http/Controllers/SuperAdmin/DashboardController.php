<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $totalActiveUsers = User::where('role', '!=', 'superadmin')
            ->where('is_active', true)
            ->count();

        $totalInactiveUsers = User::where('role', '!=', 'superadmin')
            ->where('is_active', false)
            ->count();

        $pendingPasswordUsers = User::where('role', '!=', 'superadmin')
            ->where('must_change_pass', true)
            ->count();

        $divisions = Division::withCount([
            'users as active_members_count' => function ($query) {
                $query->where('role', '!=', 'superadmin')->where('is_active', true);
            },
        ])->get(['id', 'name', 'slug']);

        $recentUsers = User::with('division:id,name')
            ->where('role', '!=', 'superadmin')
            ->select('id', 'division_id', 'nim', 'name', 'role', 'jabatan_detail', 'is_active', 'must_change_pass', 'created_at')
            ->latest()
            ->take(6)
            ->get();

        return Inertia::render('SuperAdmin/Dashboard', [
            'stats' => [
                'active_users' => $totalActiveUsers,
                'inactive_users' => $totalInactiveUsers,
                'pending_password' => $pendingPasswordUsers,
                'total_divisions' => $divisions->count(),
            ],
            'divisions' => $divisions,
            'recentUsers' => $recentUsers,
        ]);
    }
}