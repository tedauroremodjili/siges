<?php

namespace App\Infrastructure\PDF;

use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class PdfRenderer
{
    /** A class bundle of report cards needs ~90 MB with dompdf; keep headroom. */
    private const MEMORY = 512 * 1024 * 1024;

    public function download(string $view, array $data, string $filename, string $orientation = 'portrait'): Response
    {
        $this->ensureMemory();

        return Pdf::loadView($view, $data)->setPaper('a4', $orientation)->download($filename);
    }

    public function stream(string $view, array $data, string $filename, string $orientation = 'portrait'): Response
    {
        $this->ensureMemory();

        return Pdf::loadView($view, $data)->setPaper('a4', $orientation)->stream($filename);
    }

    /** Raw PDF bytes (used by the background generator). */
    public function render(string $view, array $data, string $orientation = 'portrait'): string
    {
        $this->ensureMemory();

        return Pdf::loadView($view, $data)->setPaper('a4', $orientation)->output();
    }

    private function ensureMemory(): void
    {
        $limit = ini_get('memory_limit');
        if ($limit !== '-1' && $this->bytes($limit) < self::MEMORY) {
            ini_set('memory_limit', (string) self::MEMORY);
        }
    }

    private function bytes(string $value): int
    {
        $value = trim($value);
        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
