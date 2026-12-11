<?php

namespace App\Domain\Localization\Contracts;

interface MachineTranslator
{
    /** Returns the translated text, or null when no automatic translation is available. */
    public function translate(string $text, string $from, string $to): ?string;

    public function isAvailable(): bool;
}
