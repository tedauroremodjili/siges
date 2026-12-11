<?php

namespace App\Infrastructure\Translation;

use App\Domain\Localization\Contracts\MachineTranslator;
use Illuminate\Support\Facades\Http;
use Throwable;

/** LibreTranslate-compatible HTTP provider (self-hostable). */
class LibreTranslateTranslator implements MachineTranslator
{
    public function __construct(private readonly string $url, private readonly ?string $key) {}

    public function translate(string $text, string $from, string $to): ?string
    {
        try {
            $response = Http::timeout(15)->post(rtrim($this->url, '/').'/translate', array_filter([
                'q' => $text, 'source' => $from, 'target' => $to, 'format' => 'text', 'api_key' => $this->key,
            ]));

            return $response->successful() ? $response->json('translatedText') : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function isAvailable(): bool
    {
        return true;
    }
}
