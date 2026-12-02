<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DivisionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('SuperAdmin/Divisions/Index', [
            'divisions' => Division::withCount('users')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:divisions,name'],
            'description' => ['nullable', 'string'],
        ]);

        Division::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Divisi baru berhasil ditambahkan.');
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')->ignore($division->id)],
            'description' => ['nullable', 'string'],
        ]);

        $division->update([
            'name' => $validated['name'],
            'slug' => $division->slug === 'kominfo' ? 'kominfo' : Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Data divisi berhasil diperbarui.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        abort_if($division->slug === 'kominfo', 403, 'Divisi Kominfo tidak boleh dihapus karena terhubung ke modul CMS.');
        $division->delete();

        return back()->with('success', 'Divisi berhasil dihapus.');
    }
}