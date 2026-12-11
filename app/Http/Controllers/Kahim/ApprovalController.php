<?php

namespace App\Http\Controllers\Kahim;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\WorkProgram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kahim/Approvals/Index', [
            'programs' => WorkProgram::with(['division:id,name', 'pic:id,name', 'approver:id,name,role'])
                ->latest()
                ->get(),
            'divisions' => Division::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function decide(Request $request, WorkProgram$workProgram): RedirectResponse
    {
        $validated =$request->validate([
            'status' => ['required', 'in:approved,revision,rejected'],
            'approval_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $workProgram->status =$validated['status'];
        $workProgram->approval_note =$validated['approval_note'] ?? null;
        $workProgram->approved_by =$request->user()->id;
        $workProgram->save();

        return back()->with('success', "Status program kerja '{$workProgram->title}' berhasil diperbarui.");
    }
}