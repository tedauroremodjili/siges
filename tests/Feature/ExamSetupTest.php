<?php

namespace Tests\Feature;

use App\Domain\Examination\Models\ExamSession;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Timetable\Models\Classroom;

/**
 * One form: choose the classes, then the rooms, save — the students are dispersed
 * straight away and every room has its attendance list.
 */
class ExamSetupTest extends SeededTestCase
{
    private function payload(array $classIds, array $roomIds): array
    {
        return [
            'year_id' => $this->year()->id, 'name' => 'Mock exam', 'held_on' => today()->addWeek()->toDateString(),
            'starts_at' => '08:00', 'ends_at' => '10:00', 'allocation_method' => 'balanced',
            'classes' => $classIds, 'rooms' => $roomIds,
        ];
    }

    private function candidates(array $classIds): int
    {
        return Enrollment::where('academic_year_id', $this->year()->id)->whereIn('class_id', $classIds)->where('status', 'active')->count();
    }

    public function test_the_form_lists_classes_with_their_numbers_and_the_rooms(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin())->get(route('exams.create'))->assertOk()
            ->assertSee('Room A')->assertSee(__('Save and disperse the students'));
    }

    public function test_saving_disperses_the_chosen_classes_through_the_chosen_rooms(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $classes = [$this->cls('Grade 8')->id, $this->cls('Grade 9')->id];
        $rooms = Classroom::whereIn('name', ['Room A', 'Room B'])->pluck('id')->all();
        $needed = $this->candidates($classes);
        $this->assertLessThanOrEqual(60, $needed, 'two rooms of 30 seats are enough');

        $this->post(route('exams.store'), $this->payload($classes, $rooms))->assertRedirect()->assertSessionHasNoErrors();

        $exam = ExamSession::where('name', 'Mock exam')->firstOrFail();
        $this->assertSame('allocated', $exam->status);
        $this->assertSame($needed, $exam->allocations()->count(), 'every candidate has a seat');
        $this->assertEqualsCanonicalizing($rooms, $exam->rooms()->pluck('classroom_id')->all(), 'only the chosen rooms');
        foreach ($exam->rooms as $room) {
            $this->assertGreaterThan(1, $room->allocations()->distinct()->count('class_id'), 'every room mixes the classes');
            // The attendance list of the room is ready straight away.
            $this->get(route('exams.room', $room))->assertOk()->assertSee($room->allocations()->with('student')->first()->student->full_name);
        }
    }

    public function test_too_few_seats_are_refused_on_the_form(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $classes = [$this->cls('Grade 8')->id, $this->cls('Grade 9')->id, $this->cls('Grade 10')->id];
        $oneRoom = [Classroom::where('name', 'Room A')->value('id')];

        $this->from(route('exams.create'))->post(route('exams.store'), $this->payload($classes, $oneRoom))
            ->assertRedirect(route('exams.create'))->assertSessionHasErrors('rooms');
        $this->assertFalse(ExamSession::where('name', 'Mock exam')->exists(), 'nothing is saved');
    }

    public function test_without_rooms_they_are_chosen_automatically(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $classes = [$this->cls('Grade 8')->id];

        $this->post(route('exams.store'), $this->payload($classes, []))->assertRedirect()->assertSessionHasNoErrors();

        $exam = ExamSession::where('name', 'Mock exam')->firstOrFail();
        $this->assertGreaterThan(0, $exam->rooms()->count());
        $this->assertSame($this->candidates($classes), $exam->allocations()->count());
    }

    public function test_editing_keeps_seated_students_and_follows_a_removed_room(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $classes = [$this->cls('Grade 8')->id];
        $rooms = Classroom::whereIn('name', ['Room A', 'Room B'])->pluck('id')->all();
        $this->post(route('exams.store'), $this->payload($classes, $rooms));
        $exam = ExamSession::where('name', 'Mock exam')->firstOrFail();

        $this->put(route('exams.update', $exam), $this->payload($classes, [$rooms[0]]))->assertRedirect()->assertSessionHasNoErrors();

        $exam->refresh();
        $this->assertSame([$rooms[0]], $exam->rooms()->pluck('classroom_id')->all());
        $this->assertSame($this->candidates($classes), $exam->allocations()->count(), 'students of the removed room are seated again');
    }
    public function test_a_paper_has_one_subject_only(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $subjects = \App\Domain\Academic\Models\Subject::limit(2)->pluck('id')->all();

        $this->post(route('exams.store'), $this->payload([$this->cls('Grade 8')->id], []) + ['subjects' => $subjects])
            ->assertSessionHasErrors('subjects');
        $this->post(route('exams.store'), $this->payload([$this->cls('Grade 8')->id], []) + ['subjects' => [$subjects[0]]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$subjects[0]], ExamSession::where('name', 'Mock exam')->firstOrFail()->subjects()->pluck('subjects.id')->all());

        // "None" sends an empty value: the paper simply has no subject.
        $exam = ExamSession::where('name', 'Mock exam')->firstOrFail();
        $this->put(route('exams.update', $exam), $this->payload([$this->cls('Grade 8')->id], []) + ['subjects' => ['']])->assertSessionHasNoErrors();
        $this->assertSame(0, $exam->subjects()->count());
    }

    public function test_a_class_cannot_sit_two_papers_at_the_same_time(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $grade8 = $this->cls('Grade 8')->id;
        $this->post(route('exams.store'), $this->payload([$grade8], []))->assertSessionHasNoErrors();

        // 09:00-11:00 overlaps 08:00-10:00 for Grade 8: refused, nothing saved.
        $overlap = ['name' => 'Second paper', 'starts_at' => '09:00', 'ends_at' => '11:00'] + $this->payload([$grade8, $this->cls('Grade 9')->id], []);
        $this->post(route('exams.store'), $overlap)->assertSessionHasErrors('classes');
        $this->assertFalse(ExamSession::where('name', 'Second paper')->exists());

        // Right after the first paper, or another class at the same time: accepted.
        $this->post(route('exams.store'), ['name' => 'Second paper', 'starts_at' => '10:00', 'ends_at' => '12:00'] + $this->payload([$grade8], []))->assertSessionHasNoErrors();
        $this->post(route('exams.store'), ['name' => 'Third paper'] + $this->payload([$this->cls('Grade 10')->id], []))->assertSessionHasNoErrors();

        // Editing a paper does not clash with itself.
        $first = ExamSession::where('name', 'Mock exam')->firstOrFail();
        $this->put(route('exams.update', $first), $this->payload([$grade8], []))->assertSessionHasNoErrors();
    }
}
