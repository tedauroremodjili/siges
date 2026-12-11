<?php

namespace App\Application\Document;

use App\Domain\Document\Models\GeneratedDocument;
use App\Domain\School\Models\School;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Tenancy\TenantContext;
use App\Infrastructure\Outbox\Outbox;
use App\Infrastructure\PDF\PdfRenderer;
use App\Jobs\GenerateDocument;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Requests, produces and expires the PDFs generated in the background. */
class DocumentGenerator
{
    public const DISK = 'local';

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly PdfCatalog $catalog,
        private readonly PdfRenderer $pdf,
        private readonly Outbox $outbox,
    ) {}

    public function request(string $type, array $parameters, string $title): GeneratedDocument
    {
        if (! in_array($type, PdfCatalog::TYPES, true)) {
            throw new BusinessRuleViolation(__('Unknown document type.'));
        }
        $document = GeneratedDocument::create([
            'user_id' => auth()->id(), 'type' => $type, 'title' => $title,
            'parameters' => $parameters, 'locale' => app()->getLocale(),
        ]);
        $document->recordStatusChange(null, 'queued');
        GenerateDocument::dispatch($document->id)->afterCommit();

        return $document;
    }

    /** Runs in the queue worker. */
    public function generate(int $documentId): void
    {
        $document = GeneratedDocument::withoutGlobalScopes()->find($documentId);
        if (! $document || $document->status !== 'queued') {
            return;
        }
        $school = School::findOrFail($document->school_id);
        $previousTenant = $this->tenant->school();
        $previousLocale = app()->getLocale();
        $this->tenant->set($school);
        app()->setLocale($document->locale);

        try {
            $document->transitionTo('processing', null, ['attempts' => $document->attempts + 1, 'started_at' => now(), 'error' => null]);
            $build = $this->catalog->build($document->type, $document->parameters, $school);
            $bytes = $this->pdf->render($build['view'], $build['data'], $build['orientation']);

            $path = 'generated/'.$school->id.'/'.$document->id.'-'.$build['file'];
            Storage::disk(self::DISK)->put($path, $bytes);
            $document->transitionTo('ready', null, [
                'path' => $path, 'file_name' => $build['file'], 'size' => strlen($bytes), 'completed_at' => now(),
                'expires_at' => now()->addDays((int) $school->setting('export_retention_days')),
            ]);
            $this->outbox->record('document.ready', ['user_id' => $document->user_id, 'title' => $document->title, 'document_id' => $document->id]);
        } catch (Throwable $e) {
            $this->failed($document, $e);
        } finally {
            $this->tenant->set($previousTenant);
            app()->setLocale($previousLocale);
        }
    }

    /** Owner's manual retry of a failed document. */
    public function retry(GeneratedDocument $document): void
    {
        $document->transitionTo('queued', __('Retried by the user.'), ['attempts' => 0, 'error' => null]);
        GenerateDocument::dispatch($document->id)->afterCommit();
    }

    public function delete(GeneratedDocument $document): void
    {
        if ($document->path) {
            Storage::disk(self::DISK)->delete($document->path);
        }
        $document->delete();
    }

    /** Ready documents past their retention period lose their file. @return int number expired */
    public function purgeExpired(): int
    {
        $count = 0;
        GeneratedDocument::withoutGlobalScopes()->where('status', 'ready')->where('expires_at', '<', now())->each(function (GeneratedDocument $d) use (&$count) {
            Storage::disk(self::DISK)->delete((string) $d->path);
            $d->transitionTo('expired', __('Retention period over.'), ['path' => null]);
            $count++;
        });

        return $count;
    }

    private function failed(GeneratedDocument $document, Throwable $e): void
    {
        $error = mb_substr($e->getMessage(), 0, 1000);
        report($e);
        if ($document->status !== 'processing') {
            return;
        }
        // A business error (e.g. nothing to print) will not fix itself: fail at once.
        if ($e instanceof BusinessRuleViolation || $document->attempts >= GeneratedDocument::MAX_ATTEMPTS) {
            $document->transitionTo('failed', $error, ['error' => $error]);
            $this->outbox->record('document.failed', ['user_id' => $document->user_id, 'title' => $document->title, 'document_id' => $document->id]);

            return;
        }
        $document->transitionTo('queued', $error, ['error' => $error]);
        GenerateDocument::dispatch($document->id)->delay(now()->addMinute());
    }
}
