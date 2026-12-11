<?php

namespace App\Domain\Timetable\ValueObjects;

use InvalidArgumentException;

/** Immutable weekly slot: day (1-7) + [start, end). */
final class TimeSlot
{
    public readonly int $start;
    public readonly int $end;

    public function __construct(public readonly int $day, string $startsAt, string $endsAt)
    {
        if ($day < 1 || $day > 7) {
            throw new InvalidArgumentException('Day of week must be between 1 and 7.');
        }
        $this->start = self::minutes($startsAt);
        $this->end = self::minutes($endsAt);
        if ($this->end <= $this->start) {
            throw new InvalidArgumentException('End time must be after start time.');
        }
    }

    public static function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    public function overlaps(self $other): bool
    {
        return $this->day === $other->day && $this->start < $other->end && $other->start < $this->end;
    }

    public function within(self $other): bool
    {
        return $this->day === $other->day && $this->start >= $other->start && $this->end <= $other->end;
    }
}
