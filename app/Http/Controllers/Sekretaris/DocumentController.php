<?php

namespace App\Http\Controllers\Sekretaris;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Document;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            'file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $uploadedFile = $request->file('file');
        $extension = strtolower($uploadedFile->getClientOriginalExtension());
        $safeFilename = now()->format('Ymd_His').'_'.Str::random(12).'.'.$extension;

        $path = $uploadedFile->storeAs('documents', $safeFilename, 'local');

        $document = Document::create([
            'uploaded_by' => $request->user()->id,
            'title' => $validated['title'],
            'letter_number' => $validated['letter_number'] ?? null,
            'type' => $validated['type'],
            'document_date' => $validated['document_date'],
            'file_path' => $path,
        ]);

        ActivityLog::record('document.create', $document, "Arsipkan dokumen: {$document->title}");

        return back()->with('success', 'Dokumen berhasil diarsipkan.');
    }

    public function download(Document $document)
    {
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION);
        $downloadName = Str::slug($document->title).($extension ? '.'.$extension : '');

        return Storage::disk('local')->download($document->file_path, $downloadName);
    }

    public function destroy(Document $document): RedirectResponse
    {
        $title = $document->title;
        Storage::disk('local')->delete($document->file_path);
        $document->delete();

        ActivityLog::record('document.delete', $document, "Hapus arsip dokumen: {$title}");

        return back()->with('success', 'Arsip dokumen berhasil dihapus.');
    }
}