<?php

namespace Tests\Feature;

use App\Domain\Academic\Models\Subject;
use App\Domain\Examination\Models\ExamAllocation;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Timetable\Models\Classroom;

/**
 * The whole exam-day workflow, as the school does it: choose the classes, the rooms and
 * the papers of the day (one subject each, own hours), save, then every paper has its
 * room plan and attendance lists, the students change room from one paper to the next
 * and nobody sits more than twice in the same room during the evaluation.
 */
class ExamDayWorkflowTest extends SeededTestCase
{
    private function store(string $date, array $times, array $roomNames, int $subjectOffset = 0)
    {
        $subjects = Subject::orderBy('name')->pluck('id')->all();
        $papers = [];
        foreach ($times as $k => [$start, $end]) {
            $papers[] = ['subject_id' => $subjects[($subjectOffset + $k) % count($subjects)], 'starts_at' => $start, 'ends_at' => $end];
        }

        return $this->post(route('exams.store'), [
            'year_id' => $this->year()->id, 'name' => 'Mock '.$date, 'held_on' => $date, 'allocation_method' => 'balanced',
            // Same evaluation as the term's other papers.
            'academic_period_id' => $this->term1()->id,
            'classes' => [$this->cls('Grade 8')->id, $this->cls('Grade 9')->id, $this->cls('Grade 10')->id],
            'rooms' => Classroom::whereIn('name', $roomNames)->pluck('id')->all(),
            'papers' => $papers,
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection> student id => his seats in time order */
    private function seats(string $like)
    {
        return ExamAllocation::with('room', 'session')
            ->whereHas('session', fn ($q) => $q->where('name', 'like', $like))->get()
            ->sortBy(fn ($a) => $a->session->held_on->toDateString().' '.$a->session->starts_at)
            ->groupBy('student_id');
    }

    public function test_a_full_exam_day_rotates_the_students_through_the_rooms(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $date = today()->addWeeks(2)->toDateString();

        $this->store($date, [['08:00', '10:00'], ['10:30', '12:30'], ['14:00', '16:00'], ['16:15', '17:45']], ['Room A', 'Room B', 'Room C'])
            ->assertRedirect(route('exams.index'))->assertSessionHasNoErrors()->assertSessionMissing('error');

        $papers = ExamSession::with('rooms')->where('name', 'like', "Mock $date — %")->orderBy('starts_at')->get();
        $this->assertCount(4, $papers);
        $candidates = app(\App\Application\Examination\ExamAllocationService::class)->candidates($papers[0])->count();

        foreach ($papers as $paper) {
            $this->assertSame('allocated', $paper->status);
            $this->assertSame($candidates, $paper->allocations()->count(), 'everybody is seated for '.$paper->name);
            foreach ($paper->rooms as $room) {
                $this->assertLessThanOrEqual($room->capacity, $room->allocations()->count(), 'no room over capacity');
                $this->assertGreaterThan(1, $room->allocations()->distinct()->count('class_id'), 'every room mixes the classes');
                // The attendance list of each room is ready.
                $this->get(route('exams.room', $room))->assertOk();
            }
        }

        foreach ($this->seats("Mock $date — %") as $studentSeats) {
            $rooms = $studentSeats->map(fn ($a) => $a->room->classroom_id)->values();
            $this->assertCount(4, $rooms);
            for ($i = 1; $i < 4; $i++) {
                $this->assertNotSame($rooms[$i - 1], $rooms[$i], 'a student changes room from one paper to the next');
            }
            $this->assertLessThanOrEqual(2, $rooms->countBy()->max(), 'never three times in the same room');
        }
    }

    public function test_more_papers_than_the_rooms_allow_is_refused_with_a_clear_message(): void
    {
        $this->greenfield();
        $this->actingAs($this->admin());
        $day1 = today()->addWeeks(2)->toDateString();
        $day2 = today()->addWeeks(2)->addDay()->toDateString();
        $this->store($day1, [['08:00', '10:00'], ['10:30', '12:30'], ['14:00', '16:00']], ['Room A', 'Room B', 'Room C'])->assertSessionMissing('error');

        // Three more papers in the same three rooms: 6 papers + the term's other papers > 2 × 3 rooms.
        $this->from(route('exams.create'))->store($day2, [['08:00', '10:00'], ['10:30', '12:30'], ['14:00', '16:00'], ['16:15', '17:45']], ['Room A', 'Room B', 'Room C'], 3)
            ->assertRedirect(route('exams.create'))->assertSessionHas('error', fn ($m) => str_contains($m, __('Add rooms.')) || str_contains($m, 'rooms'));
        $this->assertSame(0, ExamSession::where('name', 'like', "Mock $day2 — %")->count(), 'nothing of that day is saved');

        // With more rooms, the same day goes through and the rule still holds over the whole term.
        $this->store($day2, [['08:00', '10:00'], ['10:30', '12:30'], ['14:00', '16:00'], ['16:15', '17:45']], ['Room A', 'Room B', 'Room C', 'Room D', 'Library', 'Computer room', 'Science lab'], 3)
            ->assertSessionMissing('error')->assertSessionHasNoErrors();
        foreach ($this->seats('Mock %') as $studentSeats) {
            $this->assertLessThanOrEqual(2, $studentSeats->countBy(fn ($a) => $a->room->classroom_id)->max());
        }
    }

    public function test_the_seeded_exam_day_is_on_the_students_page_with_a_room_for_every_paper(): void
    {
        $this->greenfield();
        $parent = $this->user('parent@greenfield.test');
        $child = $parent->guardian->students()->firstOrFail();
        $papers = ExamSession::where('name', 'like', 'Term 1 exams — %')->orderBy('starts_at')->get();
        $this->assertCount(3, $papers);
        $rooms = ExamAllocation::with('room.classroom')->where('student_id', $child->id)->whereIn('exam_session_id', $papers->pluck('id'))->get();
        $this->assertCount(3, $rooms, 'a seat for every paper of the day');
        $this->assertCount(3, $rooms->pluck('room.classroom_id')->unique(), 'a different room for each paper');
    }
}
