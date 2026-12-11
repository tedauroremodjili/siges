<?php

namespace Tests\Feature;

use App\Application\Examination\ExamAllocationService;
use App\Application\Student\EnrollmentService;
use App\Domain\Examination\Models\ExamSession;

/** Plan by class: each class is sent to the rooms ticked for it, the room lists follow. */
class ExamClassRoomsTest extends SeededTestCase
{
    private function exam(int $capacity = 60): ExamSession
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $exam = ExamSession::firstOrFail();
        $exam->update(['held_on' => today()->addDay()]);
        $exam->rooms()->update(['capacity' => $capacity]);
        app(ExamAllocationService::class)->allocate($exam, 'balanced', 7);

        return $exam->fresh();
    }

    public function test_ticking_rooms_seats_the_class_there_and_leaves_the_other_classes_alone(): void
    {
        $exam = $this->exam();
        $class = $this->cls('Grade 9');
        [$a, $b] = $exam->rooms()->orderBy('id')->get()->all();
        $size = $exam->allocations()->where('class_id', $class->id)->count();
        $others = $exam->allocations()->where('class_id', '!=', $class->id)->pluck('exam_room_id', 'student_id');

        $this->postJson(route('exams.classes.assign', $exam), ['class_id' => $class->id, 'rooms' => [$a->id, $b->id]])
            ->assertOk()->assertJsonStructure(['message', 'html'])
            ->assertJsonPath('html', fn ($html) => str_contains($html, 'id="class-rooms"'));

        $rooms = $exam->allocations()->where('class_id', $class->id)->pluck('exam_room_id')->unique()->sort()->values()->all();
        $this->assertEquals([$a->id, $b->id], $rooms);
        $this->assertSame($size, $exam->allocations()->where('class_id', $class->id)->count(), 'every student keeps a seat');
        $this->assertEquals($others, $exam->allocations()->where('class_id', '!=', $class->id)->pluck('exam_room_id', 'student_id'));
        $this->assertSame(2, $exam->classRooms()->where('class_id', $class->id)->count());

        // Seats stay contiguous in every room.
        foreach ($exam->rooms as $room) {
            $seats = $room->allocations()->pluck('seat_number')->map(fn ($n) => (int) $n)->sort()->values()->all();
            $this->assertSame($seats === [] ? [] : range(1, count($seats)), $seats);
        }

        // The room's attendance list on the page shows the class.
        $this->get(route('exams.show', $exam))->assertOk()->assertSee('id="class-rooms"', false)->assertSee($class->name);
    }

    public function test_not_enough_seats_is_refused_and_nothing_moves(): void
    {
        $exam = $this->exam();
        $class = $this->cls('Grade 9');
        $room = $exam->rooms()->orderBy('id')->firstOrFail();
        $room->update(['capacity' => $room->allocations()->count()]);
        $before = $exam->allocations()->pluck('exam_room_id', 'student_id');

        $this->postJson(route('exams.classes.assign', $exam), ['class_id' => $class->id, 'rooms' => [$room->id]])
            ->assertStatus(422);

        $this->assertEquals($before, $exam->allocations()->pluck('exam_room_id', 'student_id'));
        $this->assertSame(0, $exam->classRooms()->count());
    }

    public function test_unticking_every_room_takes_the_class_out_of_the_exam(): void
    {
        $exam = $this->exam();
        $class = $this->cls('Grade 9');

        $this->postJson(route('exams.classes.assign', $exam), ['class_id' => $class->id, 'rooms' => []])->assertOk();

        $this->assertFalse($exam->allocations()->where('class_id', $class->id)->exists());
        $this->assertFalse($exam->classes()->whereKey($class->id)->exists());
    }

    public function test_a_newcomer_goes_to_the_rooms_of_their_class(): void
    {
        $exam = $this->exam();
        $class = $this->cls('Grade 9');
        $class->update(['capacity' => 60]);
        $room = $exam->rooms()->orderBy('id')->get()->last();
        app(ExamAllocationService::class)->assignClass($exam, $class->id, [$room->id]);

        $student = app(EnrollmentService::class)->register(
            ['first_name' => 'Nouvel', 'last_name' => 'Arrivant', 'gender' => 'F', 'birth_date' => '2012-03-04'],
            null, $this->year(), $class);

        $this->assertEquals($room->id, $exam->allocations()->where('student_id', $student->id)->value('exam_room_id'));
    }

    public function test_a_global_allocation_forgets_the_choices_per_class(): void
    {
        $exam = $this->exam();
        $class = $this->cls('Grade 9');
        app(ExamAllocationService::class)->assignClass($exam, $class->id, [$exam->rooms()->firstOrFail()->id]);
        $this->assertSame(1, $exam->classRooms()->count());

        app(ExamAllocationService::class)->allocate($exam->fresh(), 'balanced', 7);
        $this->assertSame(0, $exam->classRooms()->count());
    }

    public function test_a_validated_plan_cannot_be_changed(): void
    {
        $exam = $this->exam();
        $exam->update(['status' => 'validated']);

        $this->postJson(route('exams.classes.assign', $exam), ['class_id' => $this->cls('Grade 9')->id, 'rooms' => []])
            ->assertForbidden();
        $this->assertTrue($exam->allocations()->where('class_id', $this->cls('Grade 9')->id)->exists());
    }
}
