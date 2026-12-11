<?php

namespace Tests\Feature;

use App\Domain\Academic\Models\Subject;
use App\Domain\Examination\Models\ExamAllocation;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Timetable\Models\Classroom;

/**
 * An exam day: several papers (one subject each, own hours) for the same classes and
 * rooms. Each paper has its own room plan, and the students change room from one paper
 * of the day to the next.
 */
class ExamDayTest extends SeededTestCase
{
    private function day(array $papers, array $extra = []): array
    {
        $this->greenfield();
        $this->actingAs($this->admin());

        return $extra + [
            'year_id' => $this->year()->id, 'name' => 'First term exams', 'held_on' => today()->addWeek()->toDateString(),
            'allocation_method' => 'balanced',
            'classes' => [$this->cls('Grade 8')->id, $this->cls('Grade 9')->id, $this->cls('Grade 10')->id],
            'rooms' => Classroom::whereIn('name', ['Room A', 'Room B', 'Room C'])->pluck('id')->all(),
            'papers' => $papers,
        ];
    }

    private function subjects(int $n): array
    {
        return Subject::orderBy('name')->limit($n)->pluck('id')->all();
    }

    public function test_the_form_offers_the_papers_of_the_day(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin())->get(route('exams.create'))->assertOk()
            ->assertSee(__('Papers of the day'))->assertSee('name="papers[0][subject_id]"', false)->assertSee(__('Add a paper'));
    }

    public function test_one_paper_per_subject_and_students_change_room_between_papers(): void
    {
        $this->greenfield();
        [$english, $maths] = $this->subjects(2);
        $payload = $this->day([
            ['subject_id' => $english, 'starts_at' => '08:00', 'ends_at' => '10:00'],
            ['subject_id' => $maths, 'starts_at' => '10:30', 'ends_at' => '12:30'],
        ]);

        $this->post(route('exams.store'), $payload)->assertRedirect(route('exams.index'))->assertSessionHasNoErrors();

        $papers = ExamSession::with('subjects')->where('name', 'like', 'First term exams — %')->orderBy('starts_at')->get();
        $this->assertCount(2, $papers);
        $this->assertSame([[$english], [$maths]], $papers->map(fn ($p) => $p->subjects->pluck('id')->all())->all());
        $this->assertSame('10:30', substr((string) $papers[1]->starts_at, 0, 5));

        // Everyone is seated for both papers, and nobody stays in the same room.
        [$first, $second] = $papers;
        $this->assertSame(90, $first->allocations()->count());
        $this->assertSame(90, $second->allocations()->count());
        $roomOf = fn (ExamSession $p) => ExamAllocation::with('room')->where('exam_session_id', $p->id)->get()
            ->mapWithKeys(fn ($a) => [$a->student_id => $a->room->classroom_id]);
        $before = $roomOf($first);
        $after = $roomOf($second);
        $same = $before->filter(fn ($room, $student) => $after[$student] === $room)->count();
        $this->assertSame(0, $same, 'every student changes room');
    }

    public function test_papers_of_the_day_cannot_overlap_or_repeat_a_subject(): void
    {
        $this->greenfield();
        [$english, $maths] = $this->subjects(2);

        $this->post(route('exams.store'), $this->day([
            ['subject_id' => $english, 'starts_at' => '08:00', 'ends_at' => '10:00'],
            ['subject_id' => $maths, 'starts_at' => '09:30', 'ends_at' => '11:30'],
        ]))->assertSessionHasErrors('papers');

        $this->post(route('exams.store'), $this->day([
            ['subject_id' => $english, 'starts_at' => '08:00', 'ends_at' => '10:00'],
            ['subject_id' => $english, 'starts_at' => '11:00', 'ends_at' => '12:00'],
        ]))->assertSessionHasErrors('papers');

        // The end before the start (11:00 → 10:03).
        $this->post(route('exams.store'), $this->day([
            ['subject_id' => $english, 'starts_at' => '11:00', 'ends_at' => '10:03'],
        ]))->assertSessionHasErrors('papers');

        $this->assertSame(0, ExamSession::where('name', 'like', 'First term exams%')->count(), 'nothing is created');
    }

    public function test_a_single_paper_keeps_its_name_and_opens_its_plan(): void
    {
        $this->greenfield();
        [$english] = $this->subjects(1);

        $response = $this->post(route('exams.store'), $this->day([['subject_id' => $english, 'starts_at' => '08:00', 'ends_at' => '10:00']]));
        $exam = ExamSession::where('name', 'First term exams')->firstOrFail();
        $response->assertRedirect(route('exams.show', $exam));
    }

    public function test_the_classes_must_be_free_during_every_paper(): void
    {
        $this->greenfield();
        [$english, $maths] = $this->subjects(2);
        $this->post(route('exams.store'), $this->day([['subject_id' => $english, 'starts_at' => '08:00', 'ends_at' => '10:00']]))->assertSessionHasNoErrors();

        // A second day plan on the same date clashes with the saved paper.
        $this->post(route('exams.store'), $this->day([
            ['subject_id' => $maths, 'starts_at' => '09:00', 'ends_at' => '11:00'],
        ], ['name' => 'Other']))->assertSessionHasErrors('classes');
    }

    public function test_the_database_refuses_a_second_subject_on_a_paper(): void
    {
        $this->greenfield();
        $exam = ExamSession::firstOrFail();
        $this->assertSame(1, $exam->subjects()->count());

        $this->expectException(\Illuminate\Database\QueryException::class);
        $exam->subjects()->attach(Subject::whereNotIn('id', $exam->subjects()->pluck('subjects.id'))->value('id'));
    }
}
