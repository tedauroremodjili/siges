<?php

namespace App\Http\Controllers\School;

use App\Application\Document\DocumentGenerator;
use App\Domain\Document\Models\GeneratedDocument;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** "My documents": PDFs requested by the user and produced in the background. */
class GeneratedDocumentController extends Controller
{
    public function index(Request $request)
    {
        $documents = GeneratedDocument::where('user_id', $request->user()->id)->latest('id')->paginate(30);
        $stuck = GeneratedDocument::where('user_id', $request->user()->id)->where('status', 'queued')
            ->where('created_at', '<', now()->subMinutes(2))->exists();

        return view('school.generated-documents', compact('documents', 'stuck'));
    }

    public function download(Request $request, GeneratedDocument $generatedDocument)
    {
        $this->own($request, $generatedDocument);
        abort_unless($generatedDocument->isReady() && Storage::disk(DocumentGenerator::DISK)->exists((string) $generatedDocument->path), 404);

        return Storage::disk(DocumentGenerator::DISK)->download($generatedDocument->path, $generatedDocument->file_name, ['Content-Type' => 'application/pdf']);
    }

    public function retry(Request $request, GeneratedDocument $generatedDocument, DocumentGenerator $generator)
    {
        $this->own($request, $generatedDocument);
        $generator->retry($generatedDocument);

        return back()->with('success', __('The document is being generated again.'));
    }

    public function destroy(Request $request, GeneratedDocument $generatedDocument, DocumentGenerator $generator)
    {
        $this->own($request, $generatedDocument);
        $generator->delete($generatedDocument);

        return back()->with('success', __('Deleted.'));
    }

    private function own(Request $request, GeneratedDocument $document): void
    {
        abort_unless($document->user_id === $request->user()->id, 404);
    }
}
