<?php

namespace App\Domain\Assessment\Enums;

enum GradeStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case AbsentJustified = 'absent_justified';
    case AbsentUnjustified = 'absent_unjustified';
    case Exempt = 'exempt';
    case Pending = 'pending';

    public function label(): string
    {
        return __('enums.grade_status.'.$this->value);
    }

    /** Whether a numeric mark is expected. */
    public function requiresMark(): bool
    {
        return $this === self::Present;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
