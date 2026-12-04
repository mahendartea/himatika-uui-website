<?php

namespace App\Http\Controllers\Kadiv\Cms;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SuggestionBox;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SuggestionController extends Controller
{
    public function index(Request $request): Response
    {
        $isKominfo = $request->user()->isKominfo();

        $suggestions = SuggestionBox::latest()->get();

        if (! $isKominfo) {
            $suggestions->makeHidden(['sender_nim']);
        }

        return Inertia::render('Kadiv/Cms/Suggestions/Index', [
            'suggestions' => $suggestions,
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

        ActivityLog::record('cms.suggestion.reply', $suggestion, "Balas kotak saran #{$suggestion->id}");

        return back()->with('success', 'Tanggapan kotak saran berhasil disimpan.');
    }
}