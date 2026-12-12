<?php

namespace App\Http\Controllers\Kadiv\Minbak;

use App\Http\Controllers\Controller;
use App\Models\MinbakTalent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TalentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kadiv/Minbak/Talents', [
            'talents' => MinbakTalent::latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:120'],
            'nim' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'in:Olahraga,E-Sport,Seni & Desain,Karya Ilmiah,Public Speaking'],
            'specialty' => ['required', 'string', 'max:120'],
            'achievement' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:ready,competing,alumni'],
        ]);

        MinbakTalent::create($data);

        return back()->with('success', 'Data bakat & delegasi mahasiswa berhasil ditambahkan.');
    }

    public function update(Request $request, MinbakTalent $talent): RedirectResponse
    {
        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:120'],
            'nim' => ['nullable', 'string', 'max:30'],
            'category' => ['required', 'in:Olahraga,E-Sport,Seni & Desain,Karya Ilmiah,Public Speaking'],
            'specialty' => ['required', 'string', 'max:120'],
            'achievement' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:ready,competing,alumni'],
        ]);

        $talent->update($data);

        return back()->with('success', 'Data bakat mahasiswa berhasil diperbarui.');
    }

    public function destroy(MinbakTalent $talent): RedirectResponse
    {
        $talent->delete();

        return back()->with('success', 'Data bakat dihapus dari daftar.');
    }
}