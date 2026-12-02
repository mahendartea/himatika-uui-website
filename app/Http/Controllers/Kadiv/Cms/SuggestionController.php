<?php

namespace App\Http\Controllers\Kadiv\Cms;

use App\Http\Controllers\Controller;
use App\Models\SuggestionBox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SuggestionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kadiv/Cms/Suggestions/Index', [
            'suggestions' => SuggestionBox::latest()->get(),
        ]);
    }

    public function reply(Request $request, SuggestionBox $suggestion): RedirectResponse
    {
        $validated = $request->validate([
            'reply' => ['required', 'string', 'max:2000'],
        ]);

        $suggestion->update([
            'is_read' => true,
            'reply' => strip_tags($validated['reply']),
        ]);

        return back()->with('success', 'Tanggapan kotak saran berhasil disimpan.');
    }
}