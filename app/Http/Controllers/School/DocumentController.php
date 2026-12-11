<?php

namespace App\Http\Controllers\School;

use App\Domain\Document\Models\Document;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Student\Models\Student;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Documents live on the private disk, under the school's folder, and are served only through here. */
class DocumentController extends Controller
{
    public function store(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'owner_type' => ['required', Rule::in(['student', 'staff'])],
            'owner_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', Rule::in(Document::CATEGORIES)],
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx'],
        ]);
        $owner = $data['owner_type'] === 'student' ? Student::findOrFail($data['owner_id']) : StaffMember::findOrFail($data['owner_id']);
        $file = $request->file('file');
        $version = Document::where('documentable_type', $owner->getMorphClass())->where('documentable_id', $owner->id)->where('title', $data['title'])->max('version') + 1;

        $document = $owner->documents()->create([
            'title' => $data['title'],
            'category' => $data['category'],
            'disk' => 'local',
            'path' => $file->store('schools/'.$this->school()->id.'/documents', 'local'),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'version' => $version,
            'uploaded_by' => $request->user()->id,
        ]);
        $audit->log('document.uploaded', $document, ['title' => $document->title]);

        return back()->with('success', __('Document uploaded.'));
    }

    public function download(Document $document)
    {
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);
        $ext = pathinfo($document->path, PATHINFO_EXTENSION);

        return Storage::disk($document->disk)->download($document->path, str($document->title)->slug().'-v'.$document->version.'.'.$ext);
    }

    public function destroy(Document $document, AuditLogger $audit)
    {
        Storage::disk($document->disk)->delete($document->path);
        $audit->log('document.deleted', $document, ['title' => $document->title]);
        $document->delete();

        return back()->with('success', __('Deleted.'));
    }
}
