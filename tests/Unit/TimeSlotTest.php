<?php

namespace Tests\Unit;

use App\Domain\Timetable\ValueObjects\TimeSlot;
use PHPUnit\Framework\TestCase;

class TimeSlotTest extends TestCase
{
    public function test_overlap_rules(): void
    {
        $a = new TimeSlot(1, '08:00', '10:00');
        $this->assertTrue($a->overlaps(new TimeSlot(1, '09:00', '11:00')));
        $this->assertFalse($a->overlaps(new TimeSlot(1, '10:00', '11:00')), 'back-to-back lessons do not overlap');
        $this->assertFalse($a->overlaps(new TimeSlot(2, '09:00', '11:00')));
        $this->assertTrue((new TimeSlot(1, '08:30', '09:30'))->within(new TimeSlot(1, '08:00', '12:00')));
    }

    public function test_invalid_slot_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TimeSlot(1, '10:00', '09:00');
    }
}
