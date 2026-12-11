<?php

namespace App\Infrastructure\Translation;

use App\Domain\Localization\Contracts\MachineTranslator;

/** Used when no machine-translation provider is configured: manual translation only. */
class NullTranslator implements MachineTranslator
{
    public function translate(string $text, string $from, string $to): ?string
    {
        return null;
    }

    public function isAvailable(): bool
    {
        return false;
    }
}
