<?php

namespace App\Domain\Shared\Tenancy;

use App\Domain\School\Models\School;

/**
 * Holds the school (tenant) the current request operates on.
 * Bound as a singleton; set by the ResolveTenant middleware.
 */
class TenantContext
{
    private ?School $school = null;

    /** @var list<\Closure(?int): void> notified on every change (e.g. database row-level security) */
    private static array $listeners = [];

    public static function listen(\Closure $listener): void
    {
        self::$listeners[] = $listener;
    }

    public static function forgetListeners(): void
    {
        self::$listeners = [];
    }

    public function set(?School $school): void
    {
        $this->school = $school;
        foreach (self::$listeners as $listener) {
            $listener($school?->id);
        }
    }

    public function school(): ?School
    {
        return $this->school;
    }

    public function id(): ?int
    {
        return $this->school?->id;
    }

    public function has(): bool
    {
        return $this->school !== null;
    }

    public function require(): School
    {
        if (! $this->school) {
            abort(403, 'No school selected.');
        }

        return $this->school;
    }
}
