<?php

namespace Tests\Feature;

use App\Application\Examination\ExamAllocationService;
use App\Application\School\SchoolProvisioner;
use App\Domain\Examination\Models\ExamAllocation;
use App\Domain\Examination\Models\ExamRoom;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Identity\Models\Permission;

/**
 * Students of a class are dispersed through several exam rooms, and each student
 * (or parent) sees his exam timetable with the room and seat of every paper —
 * a permission of the exams module ("exams.view_own") that a school can withdraw.
 */
class ExamScheduleTest extends SeededTestCase
{
    /** Two papers of the same classes on two days, each with its own room plan. */
    private function twoPapers(): array
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $first = ExamSession::firstOrFail();
        $first->update(['held_on' => today()->addDay()]);

        $second = ExamSession::create([
            'academic_year_id' => $first->academic_year_id, 'academic_period_id' => $first->academic_period_id,
            'name' => 'Physics paper', 'held_on' => today()->addDays(2), 'starts_at' => '08:00', 'ends_at' => '10:00',
        ]);
        $second->classes()->sync($first->classes()->pluck('classes.id'));
        foreach ($first->rooms as $room) {
            ExamRoom::create(['exam_session_id' => $second->id, 'classroom_id' => $room->classroom_id, 'capacity' => $room->capacity]);
        }

        $service = app(ExamAllocationService::class);
        $service->allocate($first, 'balanced', 11);
        $service->allocate($second->fresh(), 'balanced', 29);

        return [$first->fresh(), $second->fresh()];
    }

    public function test_students_of_one_class_are_dispersed_through_several_rooms(): void
    {
        [$exam] = $this->twoPapers();

        foreach ($exam->classes as $class) {
            $rooms = ExamAllocation::where('exam_session_id', $exam->id)->where('class_id', $class->id)->distinct()->count('exam_room_id');
            $this->assertGreaterThan(1, $rooms, "class {$class->name} is spread over several rooms");
        }
        foreach ($exam->rooms as $room) {
            $this->assertGreaterThan(1, $room->allocations()->distinct()->count('class_id'), 'every room mixes the classes');
        }
    }

    public function test_the_portal_shows_the_exam_timetable_with_the_room_of_every_paper(): void
    {
        [$first, $second] = $this->twoPapers();
        app(ExamAllocationService::class)->validate($first);

        $parent = $this->user('parent@greenfield.test');
        $child = $parent->guardian->students()->firstOrFail();
        $seat = ExamAllocation::with('room.classroom')->where('exam_session_id', $first->id)->where('student_id', $child->id)->firstOrFail();

        $this->actingAs($parent)->get(route('portal.exams'))->assertOk()
            ->assertSee(__('My exams'))
            ->assertSee($first->name)->assertSee($seat->room->classroom->name)
            // The second plan is not validated yet: its room is already given, to be confirmed.
            ->assertSee($second->name)->assertSee(__('to be confirmed'));
    }

    public function test_the_student_keeps_seeing_every_paper_of_the_evaluation_once_it_is_sat(): void
    {
        [$first, $second] = $this->twoPapers();
        $service = app(ExamAllocationService::class);
        $service->validate($first);
        $service->validate($second);

        $parent = $this->user('parent@greenfield.test');
        $child = $parent->guardian->students()->firstOrFail();
        $firstRoom = ExamAllocation::with('room.classroom')->where('exam_session_id', $first->id)->where('student_id', $child->id)->firstOrFail()->room->classroom->name;

        // The first paper was sat yesterday and its session is completed, then archived.
        $first->update(['held_on' => today()->subDay()]);
        $first->transitionTo('completed');
        $first->transitionTo('archived');

        $this->actingAs($parent)->get(route('portal.exams'))->assertOk()
            ->assertSee($first->name)->assertSee($firstRoom)->assertSee(__('Done'))
            ->assertSee($second->name)->assertDontSee(__('to be confirmed'));

        // After the last paper, the whole evaluation is still there to look back at.
        $second->update(['held_on' => today()->subDay()]);
        $this->get(route('portal.exams'))->assertSee($first->name)->assertSee($second->name);
        $this->get(route('portal.exams.pdf', $child))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_only_the_evaluation_of_the_next_paper_is_shown(): void
    {
        [$first, $second] = $this->twoPapers();
        // A paper of an earlier evaluation, in another period.
        $other = \App\Domain\Academic\Models\AcademicPeriod::where('academic_year_id', $first->academic_year_id)
            ->whereKeyNot($first->academic_period_id)->firstOrFail();
        $old = ExamSession::create([
            'academic_year_id' => $first->academic_year_id, 'academic_period_id' => $other->id,
            'name' => 'Old history paper', 'held_on' => today()->subMonths(2), 'starts_at' => '08:00', 'ends_at' => '10:00', 'status' => 'archived',
        ]);
        $old->classes()->sync($first->classes()->pluck('classes.id'));

        $this->actingAs($this->user('parent@greenfield.test'))->get(route('portal.exams'))->assertOk()
            ->assertSee($first->name)->assertSee($second->name)->assertDontSee('Old history paper');
    }

    public function test_the_school_can_withdraw_the_permission(): void
    {
        [$first] = $this->twoPapers();
        app(ExamAllocationService::class)->validate($first);

        $parent = $this->user('parent@greenfield.test');
        $this->assertTrue($parent->can('exams.view_own'), 'granted to parents by default');

        $role = $parent->roles()->where('key', 'parent')->firstOrFail();
        $role->permissions()->detach(Permission::where('key', 'exams.view_own')->value('id'));

        // The page is closed and disappears from the space.
        $this->actingAs($parent->fresh())->get(route('portal.exams'))->assertForbidden();
        $this->get(route('portal.index'))->assertOk()->assertDontSee(route('portal.exams'), false)->assertDontSee($first->name);
    }

    public function test_student_and_parent_roles_get_the_permission_by_default(): void
    {
        $school = $this->greenfield();
        $provisioner = app(SchoolProvisioner::class);
        foreach (['student', 'parent'] as $key) {
            $role = \App\Domain\Identity\Models\Role::findOrFail($provisioner->roleId($school, $key));
            $this->assertContains('exams.view_own', $role->permissions()->pluck('key')->all(), $key);
            $this->assertContains('portal.view', $role->permissions()->pluck('key')->all(), $key);
        }
    }
    public function test_the_student_downloads_his_exam_timetable_and_only_his_own(): void
    {
        [$first] = $this->twoPapers();
        app(ExamAllocationService::class)->validate($first);
        $parent = $this->user('parent@greenfield.test');
        $child = $parent->guardian->students()->firstOrFail();
        $stranger = \App\Domain\Student\Models\Student::whereNotIn('id', $parent->guardian->students()->pluck('students.id'))->firstOrFail();

        $this->actingAs($parent)->get(route('portal.exams'))->assertSee(route('portal.exams.pdf', $child), false);
        $this->get(route('portal.exams.pdf', $child))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('portal.exams.pdf', $stranger))->assertForbidden();
    }

    public function test_nobody_sits_more_than_twice_in_the_same_room_during_an_evaluation(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $service = app(ExamAllocationService::class);
        $first = ExamSession::firstOrFail();
        $first->update(['held_on' => today()->addDay(), 'status' => 'draft']);
        $first->allocations()->delete();
        $first->rooms()->delete();
        $seats = $service->candidates($first)->count();
        // Two rooms, each big enough for everybody: only the rotation rule decides.
        $classrooms = \App\Domain\Timetable\Models\Classroom::whereIn('name', ['Room A', 'Room B'])->pluck('id');
        $papers = collect([$first]);
        for ($i = 1; $i < 5; $i++) {
            $papers->push(ExamSession::create([
                'academic_year_id' => $first->academic_year_id, 'academic_period_id' => $first->academic_period_id,
                'name' => 'Paper '.$i, 'held_on' => today()->addDays($i + 1), 'starts_at' => '08:00', 'ends_at' => '10:00',
            ]));
        }
        foreach ($papers as $paper) {
            $paper->classes()->sync($first->classes()->pluck('classes.id'));
            foreach ($classrooms as $classroom) {
                ExamRoom::create(['exam_session_id' => $paper->id, 'classroom_id' => $classroom, 'capacity' => $seats]);
            }
        }

        // Four papers with two rooms: everybody can rotate.
        foreach ($papers->take(4) as $k => $paper) {
            $service->allocate($paper->fresh(), 'balanced', 100 + $k);
        }
        $times = ExamAllocation::with('room')->whereIn('exam_session_id', $papers->take(4)->pluck('id'))->get()
            ->countBy(fn ($a) => $a->student_id.'-'.$a->room->classroom_id);
        $this->assertSame($seats * 4, $times->sum());
        $this->assertLessThanOrEqual(2, $times->max(), 'never three times in the same room');

        // A fifth paper in the same two rooms would break the rule: refused.
        $this->expectException(\App\Domain\Shared\Exceptions\BusinessRuleViolation::class);
        $service->allocate($papers[4]->fresh(), 'balanced', 999);
    }
}
