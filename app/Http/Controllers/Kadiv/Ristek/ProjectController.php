<?php

namespace App\Http\Controllers\Kadiv\Ristek;

use App\Http\Controllers\Controller;
use App\Models\RistekProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kadiv/Ristek/Projects', [
            'projects' => RistekProject::latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'creator_name' => ['required', 'string', 'max:120'],
            'creator_nim' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'in:Web,Mobile,IoT,Cyber,AI/Data'],
            'repo_url' => ['nullable', 'url', 'max:255'],
            'demo_url' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:draft,curated,featured'],
        ]);

        RistekProject::create($data);

        return back()->with('success', 'Karya mahasiswa berhasil ditambahkan ke Bank Repositori.');
    }

    public function update(Request $request, RistekProject $project): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'creator_name' => ['required', 'string', 'max:120'],
            'creator_nim' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'in:Web,Mobile,IoT,Cyber,AI/Data'],
            'repo_url' => ['nullable', 'url', 'max:255'],
            'demo_url' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:draft,curated,featured'],
        ]);

        $project->update($data);

        return back()->with('success', 'Data karya berhasil diperbarui.');
    }

    public function destroy(RistekProject $project): RedirectResponse
    {
        $project->delete();

        return back()->with('success', 'Karya dihapus dari daftar.');
    }
}