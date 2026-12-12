<?php

namespace App\Http\Controllers\Kadiv\Humas;

use App\Http\Controllers\Controller;
use App\Models\HumasPartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kadiv/Humas/Partners', [
            'partners' => HumasPartner::latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'organization' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:Himpunan,Kampus,Komunitas,Sponsor,Media Partner'],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:prospect,active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        HumasPartner::create($data);

        return back()->with('success', 'Data mitra/relasi eksternal berhasil disimpan.');
    }

    public function update(Request $request, HumasPartner $partner): RedirectResponse
    {
        $data = $request->validate([
            'organization' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:Himpunan,Kampus,Komunitas,Sponsor,Media Partner'],
            'pic_name' => ['nullable', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:prospect,active,inactive'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $partner->update($data);

        return back()->with('success', 'Data mitra berhasil diperbarui.');
    }

    public function destroy(HumasPartner $partner): RedirectResponse
    {
        $partner->delete();

        return back()->with('success', 'Mitra dihapus dari daftar.');
    }
}