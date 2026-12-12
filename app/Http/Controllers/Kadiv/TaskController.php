<?php

namespace App\Http\Controllers\Kadiv;

use App\Http\Controllers\Controller;
use App\Models\ProgramTask;
use App\Models\User;
use App\Models\WorkProgram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function store(Request $request, WorkProgram $workProgram): RedirectResponse
    {
        abort_if($workProgram->division_id !== $request->user()->division_id, 403);

        $validated = $request->validate([
            'assigned_to_user_id' => ['required', 'exists:users,id'],
            'task_name' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string'],
            'deadline' => ['required', 'date'],
        ]);

        $assignee = User::findOrFail($validated['assigned_to_user_id']);
        abort_if($assignee->division_id !== $request->user()->division_id, 403, 'Anggota bukan dari divisi Anda.');
        abort_unless($assignee->is_active, 403, 'Tidak dapat menugaskan ke akun yang sedang nonaktif.');

        $task = new ProgramTask();
        $task->work_program_id = $workProgram->id;
        $task->assigned_by_user_id = $request->user()->id;
        $task->assigned_to_user_id = $assignee->id;
        $task->task_name = $validated['task_name'];
        $task->notes = $validated['notes'] ?? null;
        $task->deadline = $validated['deadline'];
        $task->status = 'todo';
        $task->save();

        return back()->with('success', "Tugas berhasil diberikan kepada {$assignee->name}.");
    }

    public function updateStatus(Request $request, ProgramTask $task): RedirectResponse
    {
        abort_if($task->assigned_to_user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:todo,in_progress,done'],
        ]);

        $task->update(['status' => $validated['status']]);

        return back()->with('success', 'Status tugas berhasil diperbarui.');
    }

    public function destroy(Request $request, ProgramTask $task): RedirectResponse
    {
        abort_if(! $task->workProgram || $task->workProgram->division_id !== $request->user()->division_id, 403);
        $task->delete();

        return back()->with('success', 'Tugas berhasil dihapus.');
    }
}