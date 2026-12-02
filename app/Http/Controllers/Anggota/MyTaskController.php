<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Models\ProgramTask;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MyTaskController extends Controller
{
    public function updateStatus(Request $request, ProgramTask $task): RedirectResponse
    {
        // Anti-IDOR: Anggota hanya bisa update status tugas yang memang ditugaskan ke dirinya
        abort_if($task->assigned_to_user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:todo,in_progress,done'],
        ]);

        $task->update(['status' => $validated['status']]);

        return back()->with('success', 'Status pengerjaan tugas berhasil diperbarui.');
    }
}