<?php

namespace App\Domain\Assessment\Enums;

/** Marks lifecycle: draft -> submitted -> validated -> published. */
enum AssessmentStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Validated = 'validated';
    case Published = 'published';

    /** Statuses allowed to follow this one, with the permission required. */
    public function transitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted->value => 'grades.enter'],
            self::Submitted => [self::Validated->value => 'grades.validate', self::Draft->value => 'grades.validate'],
            self::Validated => [self::Published->value => 'grades.publish', self::Draft->value => 'grades.validate'],
            self::Published => [self::Draft->value => 'grades.validate'],
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }
}
