<?php

namespace App\Jobs;

use App\Application\Document\DocumentGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class GenerateDocument implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1; // retries are handled by DocumentGenerator

    public int $timeout = 300;

    public function __construct(public readonly int $documentId) {}

    public function handle(DocumentGenerator $generator): void
    {
        $generator->generate($this->documentId);
    }
}
