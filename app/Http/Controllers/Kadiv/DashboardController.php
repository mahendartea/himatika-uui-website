<?php

namespace App\Http\Controllers\Kadiv;

use App\Http\Controllers\Controller;
use App\Models\CashDue;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\HumasPartner;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\MinbakTalent;
use App\Models\Post;
use App\Models\ProgramTask;
use App\Models\RistekProject;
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
        $slug = strtolower((string)$user->division?->slug);

       $programs = WorkProgram::query()
            ->select('id', 'title', 'description', 'status', 'progress', 'target_date')
            ->withCount([
                'tasks as total_tasks',
                'tasks as done_tasks' => fn ($q) => $q->where('status', 'done'),
            ])
            ->where('division_id', $divisionId)
            ->latest()
            ->get();

        // Data anggota divisi beserta monitoring tugas & kehadiran rapat masing-masing
        $members = User::query()
            ->select('id', 'name', 'nim', 'role', 'jabatan_detail', 'angkatan')
            ->where('division_id', $divisionId)
            ->where('is_active', true)
            ->withCount([
                'tasks as total_tasks',
                'tasks as done_tasks' => fn ($q) => $q->where('status', 'done'),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (User $member) {
                $totalMeetings = MeetingAttendance::where('user_id',$member->id)->count();
                $hadirMeetings = MeetingAttendance::where('user_id',$member->id)
                    ->where('status', 'hadir')
                    ->count();

                $taskRate =$member->total_tasks > 0
                    ? ($member->done_tasks / $member->total_tasks) * 100
                    : 100;
                $attendRate =$totalMeetings > 0
                    ? ($hadirMeetings / $totalMeetings) * 100
                    : 100;

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'nim' => $member->nim,
                    'role' => $member->role,
                    'jabatan_detail' => $member->jabatan_detail,
                    'angkatan' => $member->angkatan,
                    'total_tasks' => $member->total_tasks,
                    'done_tasks' => $member->done_tasks,
                    'total_meetings' => $totalMeetings,
                    'hadir_meetings' => $hadirMeetings,
                    'activity_score' => (int) round(($taskRate * 0.6) + ($attendRate * 0.4)),
                ];
            });

        $taskStats = [
            'total' => ProgramTask::whereHas('workProgram', fn ($q) => $q->where('division_id',$divisionId))->count(),
            'done' => ProgramTask::where('status', 'done')
                ->whereHas('workProgram', fn ($q) => $q->where('division_id',$divisionId))
                ->count(),
        ];

        $incomingTasks = ProgramTask::with(['assigner:id,name', 'workProgram:id,title'])
            ->where('assigned_to_user_id', $user->id)
            ->orderBy('deadline')
            ->latest()
            ->get();

        // Data pribadi Kadiv: tagihan uang kas & kehadiran rapat
        $myCashDues = CashDue::where('user_id',$user->id)
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get(['id', 'month', 'year', 'amount', 'status', 'paid_at']);

        $unpaidCashDues =$myCashDues->filter(
            fn (CashDue $due) => !in_array(strtolower((string)$due->status), ['paid', 'lunas'], true)
        );

        $myAttendances = MeetingAttendance::with('meeting:id,title,meeting_date,location')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $myTotalMeetings =$myAttendances->count();
        $myHadirMeetings =$myAttendances->where('status', 'hadir')->count();

        $upcomingMeetings = Meeting::where('meeting_date', '>=', now()->startOfDay())
            ->orderBy('meeting_date')
            ->limit(3)
            ->get(['id', 'title', 'meeting_date', 'location']);

        $personalStats = [
            'cash' => [
                'unpaid_count' => $unpaidCashDues->count(),
                'unpaid_total' => (float) $unpaidCashDues->sum('amount'),
                'paid_count' => $myCashDues->count() -$unpaidCashDues->count(),
                'recent' => $myCashDues->take(6)->values(),
            ],
            'meetings' => [
                'total' => $myTotalMeetings,
                'hadir' => $myHadirMeetings,
                'rate' => $myTotalMeetings > 0 ? (int) round(($myHadirMeetings / $myTotalMeetings) * 100) : 0, 'recent' =>$myAttendances->take(5)->values(),
                'upcoming' => $upcomingMeetings,
            ],
        ];

        $cmsStats = null;
        if ($user->isKominfo()) {$cmsStats = [
                'posts' => Post::count(),
                'events' => Event::count(),
                'galleries' => Gallery::count(),
                'unreplied_suggestions' => SuggestionBox::whereNull('reply')->count(),
            ];
        }

        $divisionStats = null;
        if ($slug === 'ristek') {$divisionStats = [
                'type' => 'ristek',
                'total' => RistekProject::count(),
                'curated' => RistekProject::whereIn('status', ['curated', 'featured'])->count(),
                'featured' => RistekProject::where('status', 'featured')->count(),
            ];
        } elseif ($slug === 'psdm') {$totalAttend = MeetingAttendance::count();
            $hadirAttend = MeetingAttendance::where('status', 'hadir')->count();$divisionStats = [
                'type' => 'psdm',
                'active_members' => User::where('is_active', true)->where('role', '!=', 'superadmin')->count(),
                'attendance_rate' => $totalAttend > 0 ? (int) round(($hadirAttend / $totalAttend) * 100) : 0,
            ];
        } elseif ($slug === 'humas') {$divisionStats = [
                'type' => 'humas',
                'total' => HumasPartner::count(),
                'active' => HumasPartner::where('status', 'active')->count(),
                'prospect' => HumasPartner::where('status', 'prospect')->count(),
            ];
        } elseif (str_contains($slug, 'minbak') || str_contains($slug, 'minat')) {$divisionStats = [
                'type' => 'minbak',
                'total' => MinbakTalent::count(),
                'ready' => MinbakTalent::where('status', 'ready')->count(),
                'competing' => MinbakTalent::where('status', 'competing')->count(),
            ];
        }

        return Inertia::render('Kadiv/Dashboard', [
            'programs' => $programs,
            'members' => $members,
            'taskStats' => $taskStats,
            'incomingTasks' => $incomingTasks,
            'personalStats' => $personalStats,
            'cmsStats' => $cmsStats,
            'divisionStats' => $divisionStats,
        ]);
    }
}