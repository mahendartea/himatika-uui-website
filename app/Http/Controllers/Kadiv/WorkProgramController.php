<?php

namespace App\Http\Controllers\Kadiv;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkProgram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkProgramController extends Controller
{
    public function index(Request $request): Response
    {
        $divisionId =$request->user()->division_id;

        return Inertia::render('Kadiv/Programs/Index', [
            'programs' => WorkProgram::with(['approver:id,name', 'tasks.assignee:id,name,jabatan_detail'])
                ->where('division_id', $divisionId)
                ->latest()
                ->get(),
            'members' => User::where('division_id', $divisionId)
                ->where('is_active', true)
                ->select('id', 'name', 'nim', 'role', 'jabatan_detail')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user =$request->user();
        abort_unless($user->division_id, 403, 'Akun Kadiv Anda belum terhubung ke divisi mana pun.');

        $validated =$request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'target_date' => ['required', 'date'],
        ]);

        WorkProgram::create([
            'division_id' => $user->division_id,
            'pic_user_id' => $user->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'target_date' => $validated['target_date'],
            'progress' => 0,
        ]);

        return back()->with('success', 'Program kerja berhasil diajukan dan menunggu ACC Kahim/Wakahim.');
    }

    public function update(Request $request, WorkProgram$program): RedirectResponse
    {
        // Anti-IDOR: Pastikan Kadiv hanya bisa mengubah proker milik divisinya sendiri
        abort_if($program->division_id !==$request->user()->division_id, 403);

        $validated =$request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'target_date' => ['required', 'date'],
            'progress' => ['required', 'integer', 'between:0,100'],
            'mark_completed' => ['nullable', 'boolean'],
        ]);

        $markCompleted = (bool) ($validated['mark_completed'] ?? false);
        unset($validated['mark_completed']);

        if ($markCompleted && $program->status === 'approved') {$validated['progress'] = 100;
        }

        $program->update($validated);

        if (($markCompleted || $validated['progress'] === 100) &&$program->status === 'approved') {
            $program->status = 'completed';$program->save();

            return back()->with('success', 'Program kerja ditandai selesai (100%).');
        }

        return back()->with('success', 'Progres program kerja berhasil diperbarui.');
    }

    public function destroy(Request $request, WorkProgram$program): RedirectResponse
    {
        abort_if($program->division_id !==$request->user()->division_id, 403);
        abort_if(in_array($program->status, ['approved', 'completed'], true), 403, 'Proker yang sudah di-ACC atau selesai tidak dapat dihapus.');

        $program->delete();

        return back()->with('success', 'Draft program kerja dihapus.');
    }
}