<?php

namespace App\Http\Controllers\Sekben;

use App\Http\Controllers\Controller;
use App\Models\CashDue;
use App\Models\Document;
use App\Models\Finance;
use App\Models\Meeting;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $totalMeetings = Meeting::count();
        $totalDocuments = Document::count();

        $income = Finance::where('type', 'income')->sum('amount');
        $expense = Finance::where('type', 'expense')->sum('amount');
        $saldoKas = $income - $expense;

        $unpaidDuesCount = CashDue::where('status', 'unpaid')->count();
        $paidDuesCount = CashDue::where('status', 'paid')->count();

        $recentMeetings = Meeting::withCount('attendances')
            ->select('id', 'title', 'meeting_date', 'location')
            ->latest('meeting_date')
            ->take(4)
            ->get();

        $recentFinances = Finance::select('id', 'type', 'category', 'amount', 'description', 'transaction_date')
            ->latest('transaction_date')
            ->take(4)
            ->get();

        return Inertia::render('Sekben/Dashboard', [
            'stats' => [
                'total_meetings' => $totalMeetings,
                'total_documents' => $totalDocuments,
                'saldo_kas' => $saldoKas,
                'unpaid_dues' => $unpaidDuesCount,
                'paid_dues' => $paidDuesCount,
            ],
            'recentMeetings' => $recentMeetings,
            'recentFinances' => $recentFinances,
        ]);
    }
}