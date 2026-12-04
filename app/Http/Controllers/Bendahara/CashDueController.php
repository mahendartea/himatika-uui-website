<?php

namespace App\Http\Controllers\Bendahara;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CashDue;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CashDueController extends Controller
{
    public function index(Request $request): Response
    {
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        return Inertia::render('Bendahara/CashDues/Index', [
            'dues' => CashDue::with('user.division:id,name')
                ->where('month', $month)
                ->where('year', $year)
                ->get(),
            'filter' => ['month' => $month, 'year' => $year],
        ]);
    }

    public function generateMonthly(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'min:2025'],
            'amount' => ['required', 'numeric', 'min:1000'],
        ]);

        $activeMembers = User::where('role', '!=', 'superadmin')->where('is_active', true)->get();

        foreach ($activeMembers as $member) {
            CashDue::firstOrCreate(
                [
                    'user_id' => $member->id,
                    'month' => $validated['month'],
                    'year' => $validated['year'],
                ],
                [
                    'amount' => $validated['amount'],
                    'status' => 'belum_lunas',
                ]
            );
        }

        ActivityLog::record('cash_due.generate', null, "Generate tagihan kas bulan {$validated['month']}/{$validated['year']} (Rp{$validated['amount']})");

        return back()->with('success', 'Tagihan uang kas bulanan seluruh pengurus berhasil dibuat.');
    }

    public function toggleStatus(Request $request, CashDue $cashDue): RedirectResponse
    {
        $isNowPaid = $cashDue->status === 'belum_lunas';

        $cashDue->update([
            'status' => $isNowPaid ? 'lunas' : 'belum_lunas',
            'paid_at' => $isNowPaid ? now() : null,
            'verified_by' => $isNowPaid ? $request->user()->id : null,
        ]);

        $statusLabel = $isNowPaid ? 'lunas' : 'belum_lunas';
        ActivityLog::record('cash_due.toggle', $cashDue, "Ubah status kas user #{$cashDue->user_id} ({$cashDue->month}/{$cashDue->year}) menjadi {$statusLabel}");

        return back()->with('success', 'Status pembayaran kas berhasil diperbarui.');
    }
}