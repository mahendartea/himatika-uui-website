<?php

namespace App\Http\Controllers\Bendahara;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Finance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Bendahara/Finances/Index', [
            'finances' => Finance::with('recorder:id,name')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:pemasukan,pengeluaran'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:100'],
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ]);

        $path = $request->hasFile('proof_file')
            ? $request->file('proof_file')->store('finance-proofs', 'local')
            : null;

        $finance = Finance::create([
            'recorded_by' => $request->user()->id,
            'type' => $validated['type'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'transaction_date' => $validated['transaction_date'],
            'description' => $validated['description'],
            'proof_file' => $path,
        ]);

        ActivityLog::record('finance.create', $finance, "Catat {$finance->type} Rp{$finance->amount} ({$finance->category})");

        return back()->with('success', 'Transaksi keuangan berhasil dicatat.');
    }

    public function proof(Finance $finance)
    {
        abort_unless($finance->proof_file && Storage::disk('local')->exists($finance->proof_file), 404);

        return Storage::disk('local')->download($finance->proof_file);
    }

    public function destroy(Finance $finance): RedirectResponse
    {
        $desc = "{$finance->type} Rp{$finance->amount} ({$finance->category})";
        if ($finance->proof_file) {
            Storage::disk('local')->delete($finance->proof_file);
        }
        $finance->delete();

        ActivityLog::record('finance.delete', $finance, "Hapus transaksi: {$desc}");

        return back()->with('success', 'Data transaksi berhasil dihapus.');
    }
}