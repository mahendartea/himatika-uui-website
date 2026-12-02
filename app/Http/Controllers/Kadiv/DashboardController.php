<?php

namespace App\Http\Controllers\Kadiv;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Post;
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
        $user = $request->user();
        $divisionId = $user->division_id;

        $programs = WorkProgram::where('division_id', $divisionId)
            ->select('id', 'title', 'description', 'status', 'progress', 'target_date')
            ->latest()
            ->get();

        $members = User::where('division_id', $divisionId)
            ->where('is_active', true)
            ->select('id', 'name', 'nim', 'role', 'jabatan_detail')
            ->orderBy('name')
            ->get();

        $cmsStats = null;
        if ($user->isKominfo()) {
            $cmsStats = [
                'posts' => Post::count(),
                'events' => Event::count(),
                'galleries' => Gallery::count(),
                'unreplied_suggestions' => SuggestionBox::whereNull('reply')->count(),
            ];
        }

        return Inertia::render('Kadiv/Dashboard', [
            'programs' => $programs,
            'members' => $members,
            'cmsStats' => $cmsStats,
        ]);
    }
}