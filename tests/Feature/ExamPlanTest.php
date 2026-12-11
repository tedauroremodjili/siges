<?php

namespace Tests\Feature;

use App\Application\Examination\ExamAllocationService;
use App\Application\Student\EnrollmentService;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Examination\Models\ExamAllocation;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Examination\RoomAllocator;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Timetable\Models\Classroom;

/** The exam room plan is dynamic: it follows the enrolments until it is validated. */
class ExamPlanTest extends SeededTestCase
{
    private function allocatedExam(int $capacity = 35): ExamSession
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $exam = ExamSession::firstOrFail();
        $exam->update(['held_on' => today()->addDay()]);
        $exam->rooms()->update(['capacity' => $capacity]);
        app(ExamAllocationService::class)->allocate($exam, 'balanced', 7);

        return $exam->fresh();
    }

    /** Every room has seats 1..n, without gaps or duplicates. */
    private function assertSeatsContiguous(ExamSession $exam): void
    {
        foreach ($exam->rooms as $room) {
            $seats = $room->allocations()->pluck('seat_number')->map(fn ($n) => (int) $n)->sort()->values()->all();
            $this->assertSame($seats === [] ? [] : range(1, count($seats)), $seats, 'room '.$room->id);
        }
    }

    public function test_newcomers_go_where_their_class_is_least_represented(): void
    {
        $plan = [1 => [['id' => 1, 'class_id' => 10], ['id' => 2, 'class_id' => 10]], 2 => [['id' => 3, 'class_id' => 20]]];
        $result = (new RoomAllocator)->place($plan, [['id' => 4, 'class_id' => 10], ['id' => 5, 'class_id' => 20]], [1 => 3, 2 => 3]);

        $this->assertSame([4], array_column(array_slice($result['plan'][2], 1, 1), 'id'), 'class 10 is absent from room 2');
        $this->assertSame([5], array_column(array_slice($result['plan'][1], 2), 'id'));
        $this->assertSame([], $result['unseated']);

        $full = (new RoomAllocator)->place([1 => [['id' => 1, 'class_id' => 10]]], [['id' => 2, 'class_id' => 10]], [1 => 1]);
        $this->assertSame([2], $full['unseated']);
    }

    public function test_seat_order_alternates_classes(): void
    {
        $order = (new RoomAllocator)->seatOrder([
            ['id' => 1, 'class_id' => 1], ['id' => 2, 'class_id' => 1], ['id' => 3, 'class_id' => 2], ['id' => 4, 'class_id' => 2],
        ]);
        $classOf = [1 => 1, 2 => 1, 3 => 2, 4 => 2];
        for ($i = 1; $i < 4; $i++) {
            $this->assertNotSame($classOf[$order[$i]], $classOf[$order[$i - 1]]);
        }
    }

    public function test_a_student_who_leaves_is_removed_and_seated_again_when_readmitted(): void
    {
        $exam = $this->allocatedExam();
        $allocation = $exam->allocations()->firstOrFail();
        $student = $allocation->student;

        app(EnrollmentService::class)->transferOut($student, 'Moving away');
        $this->assertFalse($exam->allocations()->where('student_id', $student->id)->exists());
        $this->assertSame(89, $exam->allocations()->count());
        $this->assertSeatsContiguous($exam);

        app(EnrollmentService::class)->enroll($student->fresh(), $this->year(), SchoolClass::findOrFail($allocation->class_id));
        $this->assertTrue($exam->allocations()->where('student_id', $student->id)->exists());
        $this->assertSame(90, $exam->allocations()->count());
        $this->assertSeatsContiguous($exam);
    }

    public function test_a_new_student_is_seated_automatically(): void
    {
        $exam = $this->allocatedExam();
        $class = $this->cls('Grade 9');
        $class->update(['capacity' => 60]);
        $before = $exam->allocations()->pluck('exam_room_id', 'student_id');

        $student = app(EnrollmentService::class)->register(
            ['first_name' => 'Nouvel', 'last_name' => 'Arrivant', 'gender' => 'M', 'birth_date' => '2012-03-04'],
            null, $this->year(), $class);

        $seat = $exam->allocations()->where('student_id', $student->id)->first();
        $this->assertNotNull($seat, 'the newcomer has a seat');
        $this->assertEquals($class->id, $seat->class_id);
        $after = $exam->allocations()->where('student_id', '!=', $student->id)->pluck('exam_room_id', 'student_id');
        $this->assertEquals($before, $after, 'nobody else changed room');
        $this->assertSeatsContiguous($exam);
    }

    public function test_class_change_and_session_classes_are_followed(): void
    {
        $exam = $this->allocatedExam();
        $outside = SchoolClass::create(['name' => 'Grade 11', 'educational_level_id' => $this->cls('Grade 8')->educational_level_id, 'capacity' => 40]);
        $enrollment = Enrollment::where('class_id', $this->cls('Grade 8')->id)->where('status', 'active')->firstOrFail();

        app(EnrollmentService::class)->changeClass($enrollment, $outside);
        $this->assertFalse($exam->allocations()->where('student_id', $enrollment->student_id)->exists());

        // Removing a class from the session removes its students from the plan.
        $this->put(route('exams.update', $exam), [
            'name' => $exam->name, 'held_on' => $exam->held_on->toDateString(), 'starts_at' => '08:00', 'ends_at' => '10:00',
            'allocation_method' => 'balanced', 'classes' => [$this->cls('Grade 8')->id, $this->cls('Grade 9')->id],
        ])->assertRedirect(route('exams.show', $exam));
        $this->assertSame(0, $exam->allocations()->where('class_id', $this->cls('Grade 10')->id)->count());
        $this->assertSame(54, $exam->allocations()->count());
        $this->assertSeatsContiguous($exam);
    }

    public function test_a_validated_plan_is_frozen_then_catches_up_when_unlocked(): void
    {
        $exam = $this->allocatedExam();
        $service = app(ExamAllocationService::class);
        $service->validate($exam);
        $student = $exam->allocations()->firstOrFail()->student;

        app(EnrollmentService::class)->transferOut($student, 'Moving away');
        $this->assertTrue($exam->allocations()->where('student_id', $student->id)->exists(), 'validated plan untouched');
        $this->assertCount(1, $service->discrepancies($exam->fresh())['stale']);
        $this->get(route('exams.show', $exam))->assertOk()->assertSee($student->full_name);

        $exam->fresh()->transitionTo('allocated', 'Student left');
        $this->assertFalse($exam->allocations()->where('student_id', $student->id)->exists());
        $this->assertCount(0, $service->discrepancies($exam->fresh())['stale']);
    }

    public function test_removing_a_room_disperses_its_students(): void
    {
        $exam = $this->allocatedExam(45);
        $room = $exam->rooms()->firstOrFail();

        $this->delete(route('exams.rooms.destroy', $room))->assertRedirect();
        $this->assertSame(90, $exam->allocations()->count());
        $this->assertSame(2, $exam->rooms()->count());
        $this->assertSeatsContiguous($exam->fresh());

        // Not enough seats left: refused.
        $this->expectException(BusinessRuleViolation::class);
        app(ExamAllocationService::class)->removeRoom($exam->rooms()->firstOrFail());
    }

    public function test_rooms_are_chosen_automatically(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $exam = ExamSession::firstOrFail();
        $exam->rooms()->delete();
        Classroom::create(['name' => 'Hall', 'capacity' => 100, 'exam_capacity' => 60]);

        $this->post(route('exams.rooms.suggest', $exam))->assertRedirect();
        $names = $exam->rooms()->with('classroom')->get()->pluck('classroom.name')->sort()->values()->all();
        $this->assertContains('Hall', $names, 'largest room first');
        $this->assertGreaterThanOrEqual(90, (int) $exam->rooms()->sum('capacity'));

        app(ExamAllocationService::class)->allocate($exam->fresh(), 'balanced', 3);
        $this->assertSame(90, $exam->allocations()->count());
    }

    public function test_drag_and_drop_moves_and_swaps_in_json(): void
    {
        $exam = $this->allocatedExam();
        [$roomA, $roomB] = $exam->rooms()->orderBy('id')->get()->all();
        $a = $roomA->allocations()->firstOrFail();
        $b = $roomB->allocations()->firstOrFail();

        $this->postJson(route('exams.swap', $a), ['with' => $b->id])->assertOk()
            ->assertJsonStructure(['message', 'rooms' => [$roomA->id => ['count', 'capacity', 'mix', 'seats'], $roomB->id]]);
        $this->assertEquals($roomB->id, $a->fresh()->exam_room_id);
        $this->assertEquals($roomA->id, $b->fresh()->exam_room_id);

        $this->postJson(route('exams.move', $a), ['exam_room_id' => $roomA->id])->assertOk()
            ->assertJsonPath("rooms.{$roomA->id}.count", $roomA->allocations()->count());
        $this->assertSame('custom', $exam->fresh()->allocation_method);

        $roomA->update(['capacity' => $roomA->allocations()->count()]);
        $other = $roomB->allocations()->firstOrFail();
        $this->postJson(route('exams.move', $other), ['exam_room_id' => $roomA->id])->assertStatus(422);

        $exam->fresh()->transitionTo('validated');
        $this->postJson(route('exams.swap', $a), ['with' => $b->id])->assertStatus(422);
    }

    public function test_students_parents_and_supervisors_see_the_room(): void
    {
        $exam = $this->allocatedExam();
        app(ExamAllocationService::class)->validate($exam);

        $parent = $this->user('parent@greenfield.test');
        $student = $parent->guardian->students()->firstOrFail();
        $seat = ExamAllocation::with('room.classroom')->where('student_id', $student->id)->firstOrFail();
        $this->actingAs($parent)->get(route('portal.exams'))->assertOk()
            ->assertSee($exam->name)->assertSee($seat->room->classroom->name);

        $room = $exam->rooms()->whereNotNull('supervisor_id')->firstOrFail();
        $staff = $room->supervisor;
        $user = \App\Domain\Identity\Models\User::create(['school_id' => $exam->school_id, 'name' => 'Surveillant', 'email' => 'sup@greenfield.test', 'password' => 'Siges@2026']);
        $staff->update(['user_id' => $user->id]);
        $user->roles()->attach(app(\App\Application\School\SchoolProvisioner::class)->roleId($exam->school, 'teacher'));
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk()->assertSee($room->classroom->name);
    }

    public function test_manual_moves_respect_the_two_times_per_room_rule(): void
    {
        $exam = $this->allocatedExam();
        $service = app(ExamAllocationService::class);
        $roomA = $exam->rooms()->with('classroom')->orderBy('id')->firstOrFail();
        $roomB = $exam->rooms()->with('classroom')->orderBy('id')->skip(1)->firstOrFail();
        $student = $roomB->allocations()->firstOrFail();

        // The student already sat twice in the classroom of room A during this evaluation.
        foreach ([1, 2] as $i) {
            $earlier = ExamSession::create([
                'academic_year_id' => $exam->academic_year_id, 'academic_period_id' => $exam->academic_period_id,
                'name' => 'Earlier paper '.$i, 'held_on' => today()->subDays($i), 'starts_at' => '08:00', 'ends_at' => '10:00', 'status' => 'completed',
            ]);
            $room = \App\Domain\Examination\Models\ExamRoom::create(['exam_session_id' => $earlier->id, 'classroom_id' => $roomA->classroom_id, 'capacity' => 40]);
            ExamAllocation::create(['exam_session_id' => $earlier->id, 'exam_room_id' => $room->id, 'student_id' => $student->student_id, 'class_id' => $student->class_id, 'seat_number' => 1]);
        }

        try {
            $service->move($student->fresh(), $roomA->fresh());
            $this->fail('a third time in the same room is refused');
        } catch (BusinessRuleViolation) {
        }
        $this->postJson(route('exams.swap', $student), ['with' => $roomA->allocations()->firstOrFail()->id])->assertStatus(422);
        $this->assertEquals($roomB->id, $student->fresh()->exam_room_id);
        $this->assertCount(0, $service->rotationBreaches($exam->fresh()));
    }
}
