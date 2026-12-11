<?php

namespace Tests\Unit;

use App\Domain\Examination\RoomAllocator;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use Tests\TestCase;

class RoomAllocatorTest extends TestCase
{
    /** Grade 8: 30, Grade 9: 25, Grade 10: 35 — the specification example. */
    private function students(): array
    {
        $list = [];
        $id = 1;
        foreach ([8 => 30, 9 => 25, 10 => 35] as $class => $n) {
            for ($i = 0; $i < $n; $i++) {
                $list[] = ['id' => $id++, 'class_id' => $class, 'name' => "S$id"];
            }
        }

        return $list;
    }

    private function rooms(): array
    {
        return [['id' => 1, 'capacity' => 30], ['id' => 2, 'capacity' => 30], ['id' => 3, 'capacity' => 30]];
    }

    public function test_balanced_allocation_fills_rooms_evenly_and_mixes_classes(): void
    {
        $plan = (new RoomAllocator)->allocate($this->students(), $this->rooms(), 'balanced', 42);
        $classOf = array_column($this->students(), 'class_id', 'id');

        $this->assertSame([30, 30, 30], array_map('count', array_values($plan)));
        $all = array_merge(...array_values($plan));
        $this->assertCount(90, array_unique($all), 'every student seated exactly once');

        foreach ($plan as $studentIds) {
            $mix = array_count_values(array_map(fn ($s) => $classOf[$s], $studentIds));
            // each room gets ~10 / ~8 / ~12 of each class
            $this->assertEqualsWithDelta(10, $mix[8], 1);
            $this->assertEqualsWithDelta(25 / 3, $mix[9], 1);
            $this->assertEqualsWithDelta(35 / 3, $mix[10], 1);
        }
    }

    public function test_same_seed_reproduces_the_same_allocation(): void
    {
        $a = (new RoomAllocator)->allocate($this->students(), $this->rooms(), 'balanced', 123);
        $b = (new RoomAllocator)->allocate($this->students(), $this->rooms(), 'balanced', 123);
        $c = (new RoomAllocator)->allocate($this->students(), $this->rooms(), 'balanced', 124);
        $this->assertSame($a, $b);
        $this->assertNotSame($a, $c);
    }

    public function test_insufficient_capacity_is_refused(): void
    {
        $this->expectException(BusinessRuleViolation::class);
        (new RoomAllocator)->allocate($this->students(), [['id' => 1, 'capacity' => 30], ['id' => 2, 'capacity' => 30]], 'balanced', 1);
    }

    public function test_capacity_is_respected_with_unequal_rooms(): void
    {
        $plan = (new RoomAllocator)->allocate($this->students(), [['id' => 1, 'capacity' => 60], ['id' => 2, 'capacity' => 20], ['id' => 3, 'capacity' => 20]], 'random', 7);
        $this->assertSame([1 => 54, 2 => 18, 3 => 18], array_map('count', $plan));
    }

    public function test_by_class_keeps_classes_grouped(): void
    {
        $plan = (new RoomAllocator)->allocate($this->students(), $this->rooms(), 'by_class', 1);
        $classOf = array_column($this->students(), 'class_id', 'id');
        $this->assertSame([8], array_values(array_unique(array_map(fn ($s) => $classOf[$s], $plan[1]))));
    }
}
