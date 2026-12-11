<?php

namespace App\Application\Examination;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Examination\Models\ExamAllocation;
use App\Domain\Examination\Models\ExamClassRoom;
use App\Domain\Examination\Models\ExamRoom;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Examination\RoomAllocator;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Timetable\Models\Classroom;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Exam room plan: students of the classes taking the exam are dispersed through the
 * rooms so that every room mixes the classes. The plan stays up to date by itself
 * until it is validated: enrolments, departures, class changes, classes added to or
 * removed from the session and removed rooms are applied without re-drawing the
 * whole plan (students already seated keep their room).
 */
class ExamAllocationService
{
    public function __construct(private readonly RoomAllocator $allocator, private readonly AuditLogger $audit) {}

    /** Active students of the classes taking part in the session. */
    public function candidates(ExamSession $session): Collection
    {
        return Enrollment::with('student')
            ->where('academic_year_id', $session->academic_year_id)
            ->whereIn('class_id', $session->classes()->pluck('classes.id'))
            ->where('status', 'active')
            ->get();
    }

    public function allocate(ExamSession $session, string $method, ?int $seed = null): void
    {
        $this->assertEditable($session);
        if (! in_array($method, RoomAllocator::METHODS, true)) {
            throw new BusinessRuleViolation(__('Unknown allocation method.'));
        }

        $candidates = $this->candidates($session);
        if ($candidates->isEmpty()) {
            throw new BusinessRuleViolation(__('No student is enrolled in the selected classes.'));
        }
        if (! $session->rooms()->exists()) {
            $this->suggestRooms($session);
        }
        $rooms = $session->rooms()->with('classroom')->get();
        $seed ??= random_int(1, PHP_INT_MAX);

        $students = $candidates->map(fn ($e) => [
            'id' => $e->student_id, 'class_id' => $e->class_id,
            'name' => $e->student->last_name.' '.$e->student->first_name,
        ])->values()->all();
        $classOf = $candidates->pluck('class_id', 'student_id');

        $plan = $this->allocator->allocate($students, $rooms->map(fn ($r) => ['id' => $r->id, 'capacity' => (int) $r->capacity])->values()->all(), $method, $seed);
        $plan = $this->applyRotation($session, $plan, $rooms, $classOf->map(fn ($c) => (int) $c)->all());

        DB::transaction(function () use ($session, $plan, $classOf, $method, $seed) {
            $session->allocations()->delete();
            $session->classRooms()->delete(); // a global plan replaces the choices made class by class
            $now = now();
            $rows = [];
            foreach ($plan as $roomId => $studentIds) {
                foreach ($studentIds as $i => $studentId) {
                    $rows[] = [
                        'school_id' => $session->school_id, 'exam_session_id' => $session->id, 'exam_room_id' => $roomId,
                        'student_id' => $studentId, 'class_id' => $classOf[$studentId], 'seat_number' => $i + 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                ExamAllocation::insert($chunk);
            }
            $session->update([
                'allocation_method' => $method, 'allocation_seed' => $seed,
                'allocated_at' => $now, 'allocated_by' => auth()->id(),
            ]);
            if ($session->status === 'draft') {
                $session->transitionTo('allocated');
            }
            $this->audit->log('exam.allocated', $session, ['method' => $method, 'seed' => $seed, 'students' => count($rows)]);
        });
    }

    /**
     * Adds the school's free rooms (largest first) until every candidate has a seat.
     *
     * @return list<string> names of the rooms added
     */
    public function suggestRooms(ExamSession $session): array
    {
        $this->assertEditable($session);
        $needed = $this->candidates($session)->count() - (int) $session->rooms()->sum('capacity');
        if ($needed <= 0) {
            return [];
        }
        $used = $session->rooms()->pluck('classroom_id');
        $free = Classroom::where('is_active', true)->whereNotIn('id', $used)->get()
            ->filter(fn ($c) => $c->examCapacity() > 0)
            ->sortBy([fn ($a, $b) => $b->examCapacity() <=> $a->examCapacity(), fn ($a, $b) => $a->name <=> $b->name]);

        $chosen = collect();
        foreach ($free as $classroom) {
            if ($needed <= 0) {
                break;
            }
            $chosen->push($classroom);
            $needed -= $classroom->examCapacity();
        }
        if ($needed > 0) {
            throw new BusinessRuleViolation(__('Not enough free rooms in the school: :missing seat(s) missing.', ['missing' => $needed]));
        }
        foreach ($chosen as $classroom) {
            ExamRoom::create(['exam_session_id' => $session->id, 'classroom_id' => $classroom->id, 'capacity' => $classroom->examCapacity()]);
        }
        $this->audit->log('exam.rooms_suggested', $session, ['rooms' => $chosen->pluck('name')->all()]);

        return $chosen->pluck('name')->all();
    }

    /**
     * Brings an unvalidated plan up to date with the enrolments: leavers are removed,
     * class changes are applied and newcomers are seated where their class is the least
     * represented. Nobody else moves; the seats of the rooms concerned are re-ordered so
     * that neighbours stay from different classes.
     *
     * @return array{added:int, removed:int, unseated:int}
     */
    public function sync(ExamSession $session): array
    {
        $result = ['added' => 0, 'removed' => 0, 'unseated' => 0];
        $session->classRooms()->whereNotIn('class_id', $session->classes()->pluck('classes.id'))->delete();
        if ($session->status !== 'allocated') {
            return $result;
        }

        return DB::transaction(function () use ($session, $result) {
            $candidates = $this->candidates($session)->keyBy('student_id');
            $allocations = $session->allocations()->orderBy('exam_room_id')->orderBy('seat_number')->get();
            $rooms = $session->rooms()->get();
            $touched = [];

            foreach ($allocations as $allocation) {
                $enrollment = $candidates->get($allocation->student_id);
                if (! $enrollment) {
                    $touched[$allocation->exam_room_id] = true;
                    $allocation->delete();
                    $result['removed']++;
                } elseif ((int) $enrollment->class_id !== (int) $allocation->class_id) {
                    $allocation->update(['class_id' => $enrollment->class_id]);
                    $touched[$allocation->exam_room_id] = true;
                }
            }
            $kept = $allocations->filter(fn ($a) => $a->exists);
            $plan = [];
            foreach ($kept as $a) {
                $plan[$a->exam_room_id][] = ['id' => (int) $a->student_id, 'class_id' => (int) $a->class_id];
            }
            $seated = $kept->pluck('student_id')->map(fn ($id) => (int) $id)->flip();
            $newcomers = $candidates->reject(fn ($e) => $seated->has((int) $e->student_id))
                ->map(fn ($e) => ['id' => (int) $e->student_id, 'class_id' => (int) $e->class_id])->values()->all();

            if ($newcomers !== []) {
                // A class with chosen rooms only gets seats there; the others go anywhere.
                $capacities = $rooms->mapWithKeys(fn ($r) => [$r->id => (int) $r->capacity])->all();
                $allowed = $this->chosenRooms($session);
                $groups = collect($newcomers)->groupBy(fn ($n) => isset($allowed[$n['class_id']]) ? $n['class_id'] : 0);
                $unseated = 0;
                foreach ($groups as $classId => $group) {
                    $caps = $classId ? array_intersect_key($capacities, array_flip($allowed[$classId])) : $capacities;
                    // Rotation: a newcomer first tries the rooms he has not used twice in the evaluation.
                    $full = $this->roomsAtLimit($session, $rooms, $group->pluck('id')->all());
                    foreach ($group->groupBy(fn ($n) => implode(',', $full[$n['id']] ?? [])) as $avoid => $sub) {
                        $subCaps = $avoid === '' ? $caps : (array_diff_key($caps, array_flip(explode(',', $avoid))) ?: $caps);
                        $placed = $this->allocator->place($plan, $sub->values()->all(), $subCaps);
                        $plan = $placed['plan'];
                        $unseated += count($placed['unseated']);
                        foreach ($placed['touched'] as $roomId) {
                            $touched[$roomId] = true;
                        }
                    }
                }
                $result['unseated'] = $unseated;
                $result['added'] = count($newcomers) - $result['unseated'];
                $isNew = collect($newcomers)->pluck('id')->flip();
                foreach ($plan as $roomId => $students) {
                    foreach ($students as $student) {
                        if ($isNew->has($student['id'])) {
                            ExamAllocation::create([
                                'exam_session_id' => $session->id, 'exam_room_id' => $roomId,
                                'student_id' => $student['id'], 'class_id' => $student['class_id'], 'seat_number' => 0,
                            ]);
                        }
                    }
                }
            }

            foreach (array_keys($touched) as $roomId) {
                $this->reseat($session, $roomId, $plan[$roomId] ?? []);
            }

            if ($result['added'] || $result['removed'] || $touched) {
                $this->audit->log('exam.allocation_synced', $session, $result);
            }

            return $result;
        });
    }

    /** Re-applies the plan of every unvalidated session concerned by a change of enrolment. */
    public function syncForEnrollment(Enrollment $enrollment): void
    {
        $classes = array_filter(array_unique([(int) $enrollment->class_id, (int) $enrollment->getOriginal('class_id')]));
        $sessions = ExamSession::where('academic_year_id', $enrollment->academic_year_id)
            ->where('status', 'allocated')
            ->whereHas('classes', fn ($q) => $q->whereIn('classes.id', $classes))
            ->get();
        foreach ($sessions as $session) {
            $this->sync($session);
        }
    }

    /**
     * Differences between a plan and the current enrolments (for a validated plan,
     * which is never changed automatically).
     *
     * @return array{unseated: Collection, stale: Collection}
     */
    public function discrepancies(ExamSession $session): array
    {
        if (! $session->allocated_at) {
            return ['unseated' => collect(), 'stale' => collect()];
        }
        $candidates = $this->candidates($session)->keyBy('student_id');
        $allocations = $session->allocations()->with('student', 'room.classroom')->get();
        $seated = $allocations->pluck('student_id')->flip();

        return [
            'unseated' => $candidates->reject(fn ($e) => $seated->has($e->student_id))->values(),
            'stale' => $allocations->reject(fn ($a) => $candidates->has($a->student_id))->values(),
        ];
    }

    /** Manual adjustment before validation. */
    public function move(ExamAllocation $allocation, ExamRoom $target): array
    {
        $session = $allocation->room->session;
        $this->assertEditable($session);
        if ((int) $target->exam_session_id !== (int) $session->id) {
            abort(404);
        }
        $from = (int) $allocation->exam_room_id;
        if ($from === (int) $target->id) {
            return [$from];
        }
        if ($target->allocations()->count() >= $target->capacity) {
            throw new BusinessRuleViolation(__('Room :room is full.', ['room' => $target->classroom->name]));
        }
        $this->assertRotation($session, [[$allocation, $target]]);
        DB::transaction(function () use ($allocation, $target, $session, $from) {
            $allocation->update(['exam_room_id' => $target->id, 'seat_number' => ($target->allocations()->max('seat_number') ?? 0) + 1]);
            $this->renumber(ExamRoom::find($from));
            $session->update(['allocation_method' => 'custom']);
        });

        return [$from, (int) $target->id];
    }

    /** Two students exchange their seats (rooms may differ). */
    public function swap(ExamAllocation $a, ExamAllocation $b): array
    {
        $session = $a->room->session;
        $this->assertEditable($session);
        if ((int) $a->exam_session_id !== (int) $b->exam_session_id) {
            abort(404);
        }
        $this->assertRotation($session, [[$a, $b->room], [$b, $a->room]]);
        DB::transaction(function () use ($a, $b, $session) {
            [$roomA, $seatA] = [$a->exam_room_id, $a->seat_number];
            $a->update(['exam_room_id' => $b->exam_room_id, 'seat_number' => $b->seat_number]);
            $b->update(['exam_room_id' => $roomA, 'seat_number' => $seatA]);
            $session->update(['allocation_method' => 'custom']);
        });

        return array_values(array_unique([(int) $a->exam_room_id, (int) $b->exam_room_id]));
    }

    /** Removes a room; its students are dispersed into the other rooms when the plan is not validated. */
    public function removeRoom(ExamRoom $room): void
    {
        $session = $room->session;
        $this->assertEditable($session);
        $seated = $room->allocations()->count();
        if ($seated > 0) {
            $free = (int) $session->rooms()->whereKeyNot($room->id)->sum('capacity') - $session->allocations()->where('exam_room_id', '!=', $room->id)->count();
            if ($free < $seated) {
                throw new BusinessRuleViolation(__('The other rooms do not have enough free seats for the :n student(s) of this room.', ['n' => $seated]));
            }
        }
        DB::transaction(function () use ($room, $session) {
            $room->allocations()->delete();
            $room->delete();
            $this->sync($session);
        });
    }

    /**
     * Plan by class: the students of one class are seated in the rooms chosen for it,
     * in proportion to the seats the other classes leave free. The other classes do
     * not move; students of this class already in a chosen room keep their seat as far
     * as possible. No room ticked = the class leaves the session.
     *
     * @param  list<int>  $roomIds
     * @return array{placed:int, kept:int, removed:int}
     */
    public function assignClass(ExamSession $session, int $classId, array $roomIds): array
    {
        $this->assertEditable($session);
        $class = SchoolClass::findOrFail($classId);
        $roomIds = array_values(array_unique(array_map('intval', $roomIds)));
        $rooms = $session->rooms()->with('classroom')->whereIn('id', $roomIds)->get()->keyBy('id');
        if ($rooms->count() !== count($roomIds)) {
            abort(404);
        }

        return DB::transaction(function () use ($session, $class, $rooms) {
            $students = Enrollment::where('academic_year_id', $session->academic_year_id)
                ->where('class_id', $class->id)->where('status', 'active')
                ->pluck('student_id')->map(fn ($id) => (int) $id)->all();
            // This class's seats (also a student whose class changed in the meantime).
            $current = $session->allocations()
                ->where(fn ($q) => $q->where('class_id', $class->id)->orWhereIn('student_id', $students))
                ->orderBy('seat_number')->get();
            $touched = array_fill_keys($current->pluck('exam_room_id')->map(fn ($id) => (int) $id)->all(), true);

            $session->classRooms()->where('class_id', $class->id)->delete();

            if ($rooms->isEmpty()) {
                $session->allocations()->whereIn('id', $current->pluck('id'))->delete();
                $session->classes()->detach($class->id);
                foreach (array_keys($touched) as $roomId) {
                    $this->reseatRoom($session, $roomId);
                }
                $this->audit->log('exam.class_rooms', $session, ['class' => $class->name, 'rooms' => []]);

                return ['placed' => 0, 'kept' => 0, 'removed' => $current->count()];
            }

            if ($clash = $this->timeClashes($session->academic_year_id, $session->held_on->toDateString(), substr($session->starts_at, 0, 5), substr($session->ends_at, 0, 5), [$class->id], $session->id)) {
                throw new BusinessRuleViolation($clash[0]);
            }
            $session->classes()->syncWithoutDetaching([$class->id]);
            foreach ($rooms as $room) {
                ExamClassRoom::create(['exam_session_id' => $session->id, 'class_id' => $class->id, 'exam_room_id' => $room->id]);
            }

            // Seats left by the other classes in each chosen room.
            $others = $session->allocations()->whereIn('exam_room_id', $rooms->keys())->whereNotIn('id', $current->pluck('id'))
                ->selectRaw('exam_room_id, count(*) as c')->groupBy('exam_room_id')->pluck('c', 'exam_room_id');
            $available = $rooms->mapWithKeys(fn ($r) => [$r->id => max(0, (int) $r->capacity - (int) ($others[$r->id] ?? 0))])->all();
            $missing = count($students) - array_sum($available);
            if ($missing > 0) {
                throw new BusinessRuleViolation(__('Not enough seats for :class in the chosen rooms: :missing seat(s) missing.', ['class' => $class->name, 'missing' => $missing]));
            }
            $targets = $this->proportionalTargets(count($students), $available);

            // Rotation over the evaluation: rooms each student already used twice.
            $full = $this->roomsAtLimit($session, $rooms->values(), $students);

            // Keep whoever already sits in a chosen room, up to that room's share.
            $isStudent = array_flip($students);
            $filled = array_fill_keys(array_keys($targets), 0);
            $kept = [];
            foreach ($current as $allocation) {
                $roomId = (int) $allocation->exam_room_id;
                $sid = (int) $allocation->student_id;
                if (isset($isStudent[$sid], $targets[$roomId]) && $filled[$roomId] < $targets[$roomId] && ! isset($kept[$sid]) && ! in_array($roomId, $full[$sid] ?? [], true)) {
                    $filled[$roomId]++;
                    $kept[$sid] = true;
                    if ((int) $allocation->class_id !== $class->id) {
                        $allocation->update(['class_id' => $class->id]);
                    }
                } else {
                    $allocation->delete();
                }
            }

            $placed = 0;
            $breaches = 0;
            // Students with the fewest rooms left are placed first.
            $queue = collect($students)->reject(fn ($sid) => isset($kept[$sid]))
                ->sortByDesc(fn ($sid) => count($full[$sid] ?? []))->values();
            foreach ($queue as $sid) {
                $open = collect($targets)->filter(fn ($t, $r) => $filled[$r] < $t);
                $fresh = $open->reject(fn ($t, $r) => in_array((int) $r, $full[$sid] ?? [], true));
                if ($fresh->isEmpty()) {
                    $breaches++;
                }
                // The chosen room furthest from its share, among the rooms he has not used twice.
                $roomId = ($fresh->isNotEmpty() ? $fresh : $open)
                    ->sortByDesc(fn ($t, $r) => ($t - $filled[$r]) / max($t, 1))->keys()->first();
                ExamAllocation::create([
                    'exam_session_id' => $session->id, 'exam_room_id' => $roomId,
                    'student_id' => $sid, 'class_id' => $class->id, 'seat_number' => 0,
                ]);
                $filled[$roomId]++;
                $placed++;
            }

            foreach (array_keys($touched + array_fill_keys($rooms->keys()->all(), true)) as $roomId) {
                $this->reseatRoom($session, $roomId);
            }

            $session->update(['allocation_method' => 'custom', 'allocated_at' => now(), 'allocated_by' => auth()->id()]);
            if ($session->status === 'draft') {
                $session->transitionTo('allocated');
            }
            $this->audit->log('exam.class_rooms', $session, [
                'class' => $class->name, 'rooms' => $rooms->map(fn ($r) => $r->classroom->name)->values()->all(), 'students' => count($students),
            ]);

            if ($breaches > 0) {
                throw new BusinessRuleViolation(__(':n student(s) would sit more than twice in the same room during this evaluation: add another room.', ['n' => $breaches]));
            }

            return ['placed' => $placed, 'kept' => count($kept), 'removed' => 0];
        });
    }

    /**
     * A student cannot sit two papers at the same time: the other sessions of the same
     * day whose hours overlap, for the given classes.
     *
     * @param  list<int>  $classIds
     * @return list<string> one readable message per clash
     */
    public function timeClashes(int $yearId, string $date, string $start, string $end, array $classIds, ?int $exceptId = null): array
    {
        if ($classIds === []) {
            return [];
        }
        $sessions = ExamSession::with(['classes' => fn ($q) => $q->whereIn('classes.id', $classIds)])
            ->where('academic_year_id', $yearId)
            ->whereDate('held_on', $date)
            ->whereNotIn('status', ['archived'])
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            // Overlap: starts before the other ends and ends after the other starts.
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)
            ->whereHas('classes', fn ($q) => $q->whereIn('classes.id', $classIds))
            ->orderBy('starts_at')->get();

        return $sessions->flatMap(fn ($other) => $other->classes->map(fn ($class) => __(':class already sits ":exam" at that time (:time).', [
            'class' => $class->name, 'exam' => $other->name, 'time' => $other->timeRange(),
        ])))->values()->all();
    }

    /** A student never sits more than this many times in the same room during one evaluation. */
    public const MAX_SAME_ROOM = 2;

    /**
     * The other papers of the same evaluation: the sessions of the session's period (its
     * own period, or else the period its date falls in).
     */
    public function evaluationSessions(ExamSession $session): Collection
    {
        $period = $session->period ?? AcademicPeriod::where('academic_year_id', $session->academic_year_id)
            ->whereDate('starts_on', '<=', $session->held_on)->whereDate('ends_on', '>=', $session->held_on)
            ->orderByDesc('starts_on')->first();
        if (! $period) {
            return collect();
        }

        return ExamSession::where('academic_year_id', $session->academic_year_id)
            ->when($session->exists, fn ($q) => $q->whereKeyNot($session->id))
            ->where(fn ($q) => $q->where('academic_period_id', $period->id)
                ->orWhere(fn ($w) => $w->whereNull('academic_period_id')
                    ->whereDate('held_on', '>=', $period->starts_on)->whereDate('held_on', '<=', $period->ends_on)))
            ->get();
    }

    /**
     * Times each student already sat in each physical room during the evaluation.
     *
     * @param  list<int>|null  $studentIds
     * @return array<int, array<int,int>> student id => [classroom id => times]
     */
    public function roomHistory(ExamSession $session, ?array $studentIds = null): array
    {
        $others = $this->evaluationSessions($session)->pluck('id');
        if ($others->isEmpty()) {
            return [];
        }
        $classroomOf = ExamRoom::whereIn('exam_session_id', $others)->pluck('classroom_id', 'id');
        $history = [];
        ExamAllocation::whereIn('exam_session_id', $others)
            ->when($studentIds !== null, fn ($q) => $q->whereIn('student_id', $studentIds))
            ->get(['student_id', 'exam_room_id'])
            ->each(function ($a) use (&$history, $classroomOf) {
                $classroom = (int) ($classroomOf[$a->exam_room_id] ?? 0);
                $history[(int) $a->student_id][$classroom] = ($history[(int) $a->student_id][$classroom] ?? 0) + 1;
            });

        return $history;
    }

    /**
     * Students who would sit more than twice in the same room during the evaluation.
     *
     * @return Collection<int, ExamAllocation>
     */
    public function rotationBreaches(ExamSession $session): Collection
    {
        $allocations = $session->allocations()->with('student', 'room.classroom')->get();
        $history = $this->roomHistory($session, $allocations->pluck('student_id')->all());

        return $allocations->filter(fn ($a) => ($history[(int) $a->student_id][(int) $a->room->classroom_id] ?? 0) >= self::MAX_SAME_ROOM)->values();
    }

    /**
     * Manual moves follow the same rule as the automatic draw: nobody sits more than
     * twice in the same room during the evaluation.
     *
     * @param  list<array{0: ExamAllocation, 1: ExamRoom}>  $moves
     */
    private function assertRotation(ExamSession $session, array $moves): void
    {
        $history = $this->roomHistory($session, array_map(fn ($m) => (int) $m[0]->student_id, $moves));
        foreach ($moves as [$allocation, $room]) {
            if (($history[(int) $allocation->student_id][(int) $room->classroom_id] ?? 0) >= self::MAX_SAME_ROOM) {
                throw new BusinessRuleViolation(__(':student has already sat twice in room :room during this evaluation.', [
                    'student' => $allocation->student->full_name, 'room' => $room->classroom->name,
                ]));
            }
        }
    }

    /**
     * Rotates the students of a fresh plan:
     *  - hard rule: nobody sits a third time in the same room during the evaluation;
     *  - day rule, whenever the rooms allow it: a student changes room from one paper
     *    of the day to the next (no room twice the same day).
     */
    private function applyRotation(ExamSession $session, array $plan, Collection $rooms, array $classOf): array
    {
        $students = array_keys($classOf);
        $history = $this->roomHistory($session, $students);
        $day = $this->sameDaySeats($session, $students);
        $roomKey = $rooms->mapWithKeys(fn ($r) => [$r->id => (int) $r->classroom_id])->all();
        $capacities = $rooms->mapWithKeys(fn ($r) => [$r->id => (int) $r->capacity])->all();

        if ($history !== [] || $day !== []) {
            // Level of every room for every student (lower is better):
            // 0 fresh · 1 already used once in the evaluation · 2 already used today
            // · 3 same room as the paper just before or after · 4 forbidden (used twice).
            $start = substr((string) $session->starts_at, 0, 5);
            $level = [];
            foreach ($students as $s) {
                $before = $after = null;
                foreach ($day[$s] ?? [] as [$time, $classroom]) {
                    if ($time < $start && ($before === null || $time > $before[0])) {
                        $before = [$time, $classroom];
                    }
                    if ($time > $start && ($after === null || $time < $after[0])) {
                        $after = [$time, $classroom];
                    }
                }
                $today = array_column($day[$s] ?? [], 1);
                foreach ($roomKey as $roomId => $classroom) {
                    $times = $history[$s][$classroom] ?? 0;
                    $level[$s][$roomId] = match (true) {
                        $times >= self::MAX_SAME_ROOM => 4,
                        $classroom === ($before[1] ?? null) || $classroom === ($after[1] ?? null) => 3,
                        in_array($classroom, $today, true) => 2,
                        $times > 0 => 1,
                        default => 0,
                    };
                }
            }
            $result = $this->allocator->improve($plan, $level, $capacities, 4);
            $stuck = count(array_filter($result['level'], fn ($l) => $l >= 4));
            if ($stuck > 0) {
                $papers = $this->evaluationSessions($session)->count() + 1;
                throw new BusinessRuleViolation(__(':n student(s) would sit more than twice in the same room: this evaluation has :papers papers, so each student needs at least :needed different rooms (:rooms selected). Add rooms.', [
                    'n' => $stuck, 'papers' => $papers, 'needed' => (int) ceil($papers / self::MAX_SAME_ROOM), 'rooms' => count($roomKey),
                ]));
            }
            $plan = $result['plan'];
        }

        // Seat order: neighbours from different classes.
        foreach ($plan as $roomId => $ids) {
            $plan[$roomId] = $this->allocator->seatOrder(array_map(fn ($id) => ['id' => $id, 'class_id' => $classOf[$id] ?? 0], $ids));
        }

        return $plan;
    }

    /**
     * Rooms of each student's other papers the same day.
     *
     * @return array<int, list<array{0:string,1:int}>> student id => [[start time, classroom id], …]
     */
    private function sameDaySeats(ExamSession $session, array $studentIds): array
    {
        $others = ExamSession::where('academic_year_id', $session->academic_year_id)
            ->whereDate('held_on', $session->held_on)
            ->when($session->exists, fn ($q) => $q->whereKeyNot($session->id))
            ->pluck('starts_at', 'id');
        if ($others->isEmpty()) {
            return [];
        }
        $rooms = ExamRoom::whereIn('exam_session_id', $others->keys())->get(['id', 'exam_session_id', 'classroom_id'])->keyBy('id');
        $seats = [];
        ExamAllocation::whereIn('exam_session_id', $others->keys())->whereIn('student_id', $studentIds)
            ->get(['student_id', 'exam_room_id'])
            ->each(function ($a) use (&$seats, $rooms, $others) {
                $room = $rooms->get($a->exam_room_id);
                if ($room) {
                    $seats[(int) $a->student_id][] = [substr((string) $others[$room->exam_session_id], 0, 5), (int) $room->classroom_id];
                }
            });

        return $seats;
    }

    /**
     * Rooms each student already sits in on the same day (the other papers of that date).
     *
     * @param  list<int>  $studentIds
     * @return array<int, array<int,int>> student id => [classroom id => times]
     */
    public function dayHistory(ExamSession $session, array $studentIds): array
    {
        $others = ExamSession::where('academic_year_id', $session->academic_year_id)
            ->whereDate('held_on', $session->held_on)
            ->when($session->exists, fn ($q) => $q->whereKeyNot($session->id))
            ->pluck('id');
        if ($others->isEmpty()) {
            return [];
        }
        $classroomOf = ExamRoom::whereIn('exam_session_id', $others)->pluck('classroom_id', 'id');
        $history = [];
        ExamAllocation::whereIn('exam_session_id', $others)->whereIn('student_id', $studentIds)
            ->get(['student_id', 'exam_room_id'])
            ->each(function ($a) use (&$history, $classroomOf) {
                $classroom = (int) ($classroomOf[$a->exam_room_id] ?? 0);
                $history[(int) $a->student_id][$classroom] = ($history[(int) $a->student_id][$classroom] ?? 0) + 1;
            });

        return $history;
    }

    /** @return array<int, list<int>> student id => exam room ids he already used twice */
    private function roomsAtLimit(ExamSession $session, Collection $rooms, array $studentIds): array
    {
        $history = $this->roomHistory($session, $studentIds);
        $full = [];
        foreach ($history as $studentId => $byClassroom) {
            foreach ($rooms as $room) {
                if (($byClassroom[(int) $room->classroom_id] ?? 0) >= self::MAX_SAME_ROOM) {
                    $full[$studentId][] = (int) $room->id;
                }
            }
        }

        return $full;
    }

    /**
     * Everything the "classes and rooms" grid shows: for each class its headcount and
     * the rooms holding it; for each room its fill and attendance list (seat order).
     */
    public function classRoomGrid(ExamSession $session): array
    {
        $rooms = $session->rooms()->with('classroom')->get()->sortBy(fn ($r) => $r->classroom->name)->values();
        $allocations = $session->allocations()->with('student', 'schoolClass')->orderBy('seat_number')->get();
        $byRoom = $allocations->groupBy('exam_room_id');
        $chosen = $this->chosenRooms($session);
        $headcount = Enrollment::where('academic_year_id', $session->academic_year_id)->where('status', 'active')
            ->selectRaw('class_id, count(*) as c')->groupBy('class_id')->pluck('c', 'class_id');
        $inSession = $session->classes()->pluck('classes.id')->map(fn ($id) => (int) $id)->flip();
        $classes = SchoolClass::whereIn('id', $headcount->keys()->merge($inSession->keys()))->orderBy('name')->get();

        return [
            'rooms' => $rooms->map(fn ($r) => [
                'id' => (int) $r->id,
                'name' => $r->classroom->name,
                'capacity' => (int) $r->capacity,
                'count' => $byRoom->get($r->id)?->count() ?? 0,
                'mix' => ($byRoom->get($r->id) ?? collect())->groupBy(fn ($a) => $a->schoolClass?->name)->map->count()->all(),
                'students' => ($byRoom->get($r->id) ?? collect())->map(fn ($a) => [
                    'seat' => (int) $a->seat_number, 'name' => $a->student->full_name,
                    'matricule' => $a->student->matricule, 'class' => $a->schoolClass?->name,
                ])->values()->all(),
            ])->all(),
            'classes' => $classes->map(function ($c) use ($headcount, $inSession, $chosen, $allocations) {
                $seats = $allocations->where('class_id', $c->id)->countBy('exam_room_id')->mapWithKeys(fn ($n, $r) => [(int) $r => $n])->all();

                return [
                    'id' => (int) $c->id,
                    'name' => $c->name,
                    'students' => (int) ($headcount[$c->id] ?? 0),
                    'in_session' => $inSession->has((int) $c->id),
                    // Rooms ticked: chosen ones, or (automatic plan) the rooms the class sits in.
                    'rooms' => $chosen[$c->id] ?? array_keys($seats),
                    'seats' => $seats,
                    'seated' => array_sum($seats),
                ];
            })->all(),
        ];
    }

    /** @return array<int, list<int>> class id => chosen room ids */
    private function chosenRooms(ExamSession $session): array
    {
        return $session->classRooms()->get()->groupBy('class_id')
            ->map(fn ($g) => $g->pluck('exam_room_id')->map(fn ($id) => (int) $id)->all())->all();
    }

    /**
     * Splits $n students over rooms in proportion to their free seats (largest remainder).
     *
     * @param  array<int,int>  $available  room id => free seats
     * @return array<int,int> room id => students
     */
    private function proportionalTargets(int $n, array $available): array
    {
        $total = array_sum($available);
        $targets = [];
        $remainders = [];
        foreach ($available as $roomId => $free) {
            $exact = $total > 0 ? $n * $free / $total : 0;
            $targets[$roomId] = min($free, (int) floor($exact));
            $remainders[$roomId] = $exact - floor($exact);
        }
        $left = $n - array_sum($targets);
        arsort($remainders);
        foreach (array_keys($remainders) as $roomId) {
            if ($left <= 0) {
                break;
            }
            if ($targets[$roomId] < $available[$roomId]) {
                $targets[$roomId]++;
                $left--;
            }
        }
        foreach ($available as $roomId => $free) {
            while ($left > 0 && $targets[$roomId] < $free) {
                $targets[$roomId]++;
                $left--;
            }
        }

        return $targets;
    }

    /** Re-orders the seats of a room from its current occupants (classes interleaved). */
    private function reseatRoom(ExamSession $session, int $roomId): void
    {
        $students = $session->allocations()->where('exam_room_id', $roomId)->orderBy('seat_number')->orderBy('id')->get()
            ->map(fn ($a) => ['id' => (int) $a->student_id, 'class_id' => (int) $a->class_id])->all();
        $this->reseat($session, $roomId, $students);
    }

    /** Locks the allocation (checks are made by the session's lifecycle). */
    public function validate(ExamSession $session): void
    {
        $session->transitionTo('validated');
    }

    public function renumber(ExamRoom $room): void
    {
        $room->allocations()->get()->values()->each(function ($a, $i) {
            if ((int) $a->seat_number !== $i + 1) {
                $a->update(['seat_number' => $i + 1]);
            }
        });
    }

    /**
     * Current state of some rooms, for the interactive plan.
     *
     * @param  list<int>  $roomIds
     */
    public function roomsState(ExamSession $session, array $roomIds): array
    {
        $state = [];
        foreach ($session->rooms()->whereIn('id', $roomIds)->get() as $room) {
            $allocations = $room->allocations()->get(['id', 'class_id', 'seat_number']);
            $state[$room->id] = [
                'count' => $allocations->count(),
                'capacity' => (int) $room->capacity,
                'mix' => $allocations->groupBy('class_id')->map->count(),
                'seats' => $allocations->map(fn ($a) => [(int) $a->id, (int) $a->seat_number])->values(),
            ];
        }

        return $state;
    }

    private function reseat(ExamSession $session, int $roomId, array $students): void
    {
        $order = array_flip($this->allocator->seatOrder($students));
        $session->allocations()->where('exam_room_id', $roomId)->get()->each(function ($a) use ($order) {
            $seat = ($order[(int) $a->student_id] ?? 0) + 1;
            if ((int) $a->seat_number !== $seat) {
                $a->update(['seat_number' => $seat]);
            }
        });
    }

    private function assertEditable(ExamSession $session): void
    {
        if ($session->isLocked()) {
            throw new BusinessRuleViolation(__('This exam session is validated and can no longer be changed.'));
        }
    }
}
