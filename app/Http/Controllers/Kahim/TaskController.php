<?php

namespace App\Http\Controllers\Kahim;

use App\Http\Controllers\Controller;
use App\Models\ProgramTask;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(): Response
    {
        $tasks = ProgramTask::with([
            'assignee:id,name,nim,role,jabatan_detail,division_id',
            'assignee.division:id,name',
            'assigner:id,name',
        ])
            ->whereNull('work_program_id')
            ->latest()
            ->get();

        $members = User::with('division:id,name')
            ->where('is_active', true)
            ->whereIn('role', ['kadiv', 'anggota', 'sekben', 'wakahim'])
            ->select('id', 'name', 'nim', 'role', 'jabatan_detail', 'division_id')
            ->orderBy('division_id')
            ->orderBy('name')
            ->get();

        return Inertia::render('Kahim/Tasks/Index', [
            'tasks' => $tasks,
            'members' => $members,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to_user_id' => ['required', 'exists:users,id'],
            'category_label' => ['nullable', 'string', 'max:120'],
            'task_name' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string'],
            'deadline' => ['required', 'date'],
        ]);

        $assignee = User::findOrFail($validated['assigned_to_user_id']);
        abort_if(in_array($assignee->role, ['superadmin', 'kahim'], true), 403);
        abort_unless($assignee->is_active, 403, 'Tidak dapat menugaskan ke akun yang sedang nonaktif.');

        $task = new ProgramTask();
        $task->work_program_id = null;
        $task->assigned_by_user_id = $request->user()->id;
        $task->assigned_to_user_id = $assignee->id;
        $task->category_label = trim((string) ($validated['category_label'] ?? '')) ?: 'Instruksi Kahim';
        $task->task_name = $validated['task_name'];
        $task->notes = $validated['notes'] ?? null;
        $task->deadline = $validated['deadline'];
        $task->status = 'todo';
        $task->save();

        return back()->with('success', "Tugas berhasil diberikan kepada {$assignee->name}.");
    }

    public function destroy(ProgramTask $task): RedirectResponse
    {
        abort_unless(is_null($task->work_program_id), 403);
        $task->delete();

        return back()->with('success', 'Tugas berhasil dihapus.');
    }
}