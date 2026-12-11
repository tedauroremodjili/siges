<?php

namespace App\Application\Timetable;

use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Staff\Models\TeacherAvailability;
use App\Domain\Timetable\Models\Classroom;
use App\Domain\Timetable\Models\TimetableEntry;
use App\Domain\Timetable\ValueObjects\TimeSlot;

/**
 * Detects timetable conflicts before an entry is saved:
 * teacher double-booked, room double-booked, class double-booked,
 * teacher unavailable, room capacity below class size.
 */
class ConflictChecker
{
    /** @return list<string> human readable conflicts (empty = OK) */
    public function check(array $entry, ?int $ignoreId = null): array
    {
        $slot = new TimeSlot((int) $entry['day_of_week'], $entry['starts_at'], $entry['ends_at']);
        $conflicts = [];

        $sameDay = TimetableEntry::with('subject', 'schoolClass', 'teacher', 'classroom')
            ->where('academic_year_id', $entry['academic_year_id'])
            ->where('day_of_week', $slot->day)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get()
            ->filter(fn (TimetableEntry $e) => $e->slot()->overlaps($slot));

        foreach ($sameDay as $other) {
            $when = substr($other->starts_at, 0, 5).'-'.substr($other->ends_at, 0, 5);
            if ((int) $other->class_id === (int) $entry['class_id']) {
                $conflicts[] = __('Class :class already has :subject at :time.', ['class' => $other->schoolClass->name, 'subject' => $other->subject->name, 'time' => $when]);
            }
            if (! empty($entry['staff_member_id']) && (int) $other->staff_member_id === (int) $entry['staff_member_id']) {
                $conflicts[] = __('Teacher :teacher already teaches :class at :time.', ['teacher' => $other->teacher->full_name, 'class' => $other->schoolClass->name, 'time' => $when]);
            }
            if (! empty($entry['classroom_id']) && (int) $other->classroom_id === (int) $entry['classroom_id']) {
                $conflicts[] = __('Room :room is already used by :class at :time.', ['room' => $other->classroom->name, 'class' => $other->schoolClass->name, 'time' => $when]);
            }
        }

        if (! empty($entry['staff_member_id'])) {
            $availabilities = TeacherAvailability::where('staff_member_id', $entry['staff_member_id'])->get();
            // No availability declared = available at any time.
            if ($availabilities->isNotEmpty()) {
                $fits = $availabilities->contains(fn ($a) => $slot->within(new TimeSlot((int) $a->day_of_week, substr($a->starts_at, 0, 5), substr($a->ends_at, 0, 5))));
                if (! $fits) {
                    $conflicts[] = __('The teacher is not available at this time.');
                }
            }
        }

        if (! empty($entry['classroom_id'])) {
            $room = Classroom::find($entry['classroom_id']);
            $class = SchoolClass::find($entry['class_id']);
            $size = $class?->activeEnrollments($entry['academic_year_id'])->count() ?? 0;
            if ($room && $size > $room->capacity) {
                $conflicts[] = __('Room :room holds :capacity students but the class has :size.', ['room' => $room->name, 'capacity' => $room->capacity, 'size' => $size]);
            }
        }

        return array_values(array_unique($conflicts));
    }
}
