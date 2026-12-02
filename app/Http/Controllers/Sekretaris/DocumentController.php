<?php

namespace App\Http\Controllers\Sekretaris;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class DocumentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Sekretaris/Documents/Index', [
            'documents' => Document::with('uploader:id,name')->latest('document_date')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'letter_number' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'in:surat_masuk,surat_keluar,proposal,lpj,lainnya'],
            'document_date' => ['required', 'date'],
            // Strict MIME & ukuran maksimal 5MB mencegah upload script berbahaya (.php/.exe)
            'file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        // Arsip surat bersifat internal: simpan di disk privat, bukan public.
        $path = $request->file('file')->store('documents', 'local');

        Document::create([
            'uploaded_by' => $request->user()->id,
            'title' => $validated['title'],
            'letter_number' => $validated['letter_number'] ?? null,
            'type' => $validated['type'],
            'document_date' => $validated['document_date'],
            'file_path' => $path,
        ]);

        return back()->with('success', 'Dokumen berhasil diarsipkan.');
    }

    public function download(Document $document)
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $document->file_path,
            $document->title.($extension ? '.'.$extension : ''),
        );
    }

    public function destroy(Document $document): RedirectResponse
    {
        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        return back()->with('success', 'Arsip dokumen berhasil dihapus.');
    }
}