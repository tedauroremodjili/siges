<?php

namespace App\Http\Controllers\Exam;

use App\Application\Examination\ExamAllocationService;
use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Examination\Models\ExamAllocation;
use App\Domain\Examination\Models\ExamRoom;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Examination\RoomAllocator;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Timetable\Models\Classroom;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use App\Infrastructure\PDF\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ExamController extends Controller
{
    public const DOCUMENTS = ['general', 'absents', 'report'];

    public const ROOM_DOCUMENTS = ['list', 'attendance'];

    public function index(Request $request)
    {
        $year = $this->year($request);
        $exams = ExamSession::with('classes', 'period')->withCount('rooms', 'allocations')
            ->where('academic_year_id', $year->id)->orderByDesc('held_on')->get();

        return view('exams.index', compact('exams', 'year'));
    }

    public function create(Request $request)
    {
        return view('exams.form', ['exam' => new ExamSession(['held_on' => today(), 'starts_at' => '08:00', 'ends_at' => '10:00', 'allocation_method' => 'balanced'])] + $this->options($request));
    }

    /**
     * Creates the papers of an exam day: one session per subject, same classes and rooms,
     * in time order. Each paper is dispersed in turn, so that a student changes room from
     * one paper of the day to the next whenever the rooms allow it.
     */
    public function store(Request $request)
    {
        $year = $this->year($request);
        $data = $this->validated($request, $year);
        $papers = collect($data['papers'])->sortBy('starts_at')->values();
        $subjectNames = Subject::whereIn('id', $papers->pluck('subject_id')->filter())->pluck('name', 'id');
        $several = $papers->count() > 1;

        $exams = DB::transaction(function () use ($data, $year, $papers, $subjectNames, $several) {
            $common = collect($data)->except('classes', 'subjects', 'rooms', 'papers', 'starts_at', 'ends_at')->all();

            return $papers->map(function (array $paper, int $i) use ($data, $year, $common, $subjectNames, $several) {
                $name = $data['name'];
                if ($several) {
                    $name .= ' — '.($paper['subject_id'] ? $subjectNames[$paper['subject_id']] : __('Paper :n', ['n' => $i + 1]));
                }
                $exam = ExamSession::create(['name' => $name, 'starts_at' => $paper['starts_at'], 'ends_at' => $paper['ends_at']] + $common
                    + ['academic_year_id' => $year->id, 'status' => 'draft']);
                $exam->classes()->sync($data['classes']);
                $exam->subjects()->sync(array_filter([$paper['subject_id']]));
                $this->planRooms($exam, $data['rooms'] ?? []);

                return $exam->fresh();
            });
        });

        if (! $several) {
            return redirect()->route('exams.show', $exams->first())->with('success', $this->planMessage($exams->first()));
        }

        return redirect()->route('exams.index')->with('success', __(':n papers created for :date. Every room has its attendance list, and the students change room from one paper to the next.', [
            'n' => $exams->count(), 'date' => $exams->first()->held_on->translatedFormat('l j F'),
        ]));
    }

    public function edit(Request $request, ExamSession $exam)
    {
        abort_if($exam->isLocked(), 403);

        return view('exams.form', ['exam' => $exam->load('classes', 'subjects')] + $this->options($request));
    }

    public function update(Request $request, ExamSession $exam)
    {
        abort_if($exam->isLocked(), 403);
        $data = $this->validated($request, $exam->academicYear, $exam);
        DB::transaction(function () use ($exam, $data) {
            $paper = $data['papers'][0];
            $exam->update(['starts_at' => $paper['starts_at'], 'ends_at' => $paper['ends_at']] + collect($data)->except('classes', 'subjects', 'rooms', 'papers', 'starts_at', 'ends_at')->all());
            $exam->classes()->sync($data['classes']);
            $exam->subjects()->sync(array_filter([$paper['subject_id']]));
            // Rooms added or removed; students of added classes are seated, those of removed classes leave the plan.
            $this->planRooms($exam->fresh(), $data['rooms'] ?? []);
        });

        return redirect()->route('exams.show', $exam)->with('success', $this->planMessage($exam->fresh()));
    }

    public function destroy(ExamSession $exam)
    {
        abort_if($exam->isLocked(), 403);
        $exam->delete();

        return redirect()->route('exams.index')->with('success', __('Deleted.'));
    }

    public function show(ExamSession $exam, ExamAllocationService $service)
    {
        $exam->load('classes', 'subjects', 'period', 'allocator', 'rooms.classroom', 'rooms.supervisor');
        $rooms = $exam->rooms()->with('classroom', 'supervisor')->withCount('allocations')->get();
        $candidates = $service->candidates($exam);
        $allocations = $exam->allocations()->with('student', 'schoolClass')->get()->groupBy('exam_room_id');

        // Class mix per room, to show the balance achieved.
        $mix = $allocations->map(fn ($list) => $list->groupBy('class_id')->map->count());
        // A colour per class, so that the dispersion is visible at a glance.
        $colors = $exam->classes->values()->mapWithKeys(fn ($c, $i) => [$c->id => $i % 8]);

        return view('exams.show', [
            'exam' => $exam, 'rooms' => $rooms, 'allocations' => $allocations, 'mix' => $mix, 'colors' => $colors,
            'gaps' => $service->discrepancies($exam),
            'candidateCount' => $candidates->count(),
            'capacity' => $rooms->sum('capacity'),
            'byClass' => $candidates->groupBy('class_id')->map->count(),
            'classrooms' => Classroom::where('is_active', true)->whereNotIn('id', $rooms->pluck('classroom_id'))->orderBy('name')->get(),
            'supervisors' => StaffMember::where('status', 'active')->orderBy('last_name')->get(),
            'methods' => RoomAllocator::METHODS,
        ]);
    }

    public function addRoom(Request $request, ExamSession $exam)
    {
        abort_if($exam->isLocked(), 403);
        $data = $request->validate([
            'classroom_ids' => ['required', 'array', 'min:1'],
            'classroom_ids.*' => [tenant_exists('classrooms')],
        ]);
        foreach (Classroom::whereIn('id', $data['classroom_ids'])->get() as $room) {
            ExamRoom::firstOrCreate(['exam_session_id' => $exam->id, 'classroom_id' => $room->id], ['capacity' => $room->examCapacity()]);
        }

        return $this->done('Rooms added.');
    }

    public function updateRoom(Request $request, ExamRoom $room)
    {
        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:1', 'max:2000'],
            'supervisor_id' => ['nullable', tenant_exists('staff_members')],
        ]);
        if ($room->session->isLocked()) {
            unset($data['capacity']);
        } elseif ($data['capacity'] < $room->allocations()->count()) {
            throw new BusinessRuleViolation(__('More students are already seated in this room than the new capacity.'));
        }
        $room->update($data);

        return $this->done();
    }

    public function removeRoom(ExamRoom $room, ExamAllocationService $service)
    {
        abort_if($room->session->isLocked(), 403);
        $service->removeRoom($room);

        return $this->done('Room removed; its students were seated in the other rooms.');
    }

    public function suggestRooms(ExamSession $exam, ExamAllocationService $service)
    {
        $added = $service->suggestRooms($exam);
        $service->sync($exam->fresh());

        return $added
            ? $this->done(__('Rooms added: :rooms.', ['rooms' => implode(', ', $added)]))
            : $this->done('The rooms already have enough seats.');
    }

    public function allocate(Request $request, ExamSession $exam, ExamAllocationService $service)
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(RoomAllocator::METHODS)],
            'seed' => ['nullable', 'integer', 'min:1'],
        ]);
        $service->allocate($exam, $data['method'], $data['seed'] ?? null);

        return $this->done('Students allocated to rooms.');
    }

    /**
     * Plan by class: the rooms ticked for one class. Answers JSON (the grid is redrawn
     * in place) or redirects back when JavaScript is off.
     */
    public function assignClass(Request $request, ExamSession $exam, ExamAllocationService $service)
    {
        abort_if($exam->isLocked(), 403);
        $data = $request->validate([
            'class_id' => ['required', 'integer', tenant_exists('classes')],
            'rooms' => ['array'],
            'rooms.*' => ['integer'],
        ]);
        $class = SchoolClass::findOrFail($data['class_id']);

        try {
            $result = $service->assignClass($exam, $class->id, $data['rooms'] ?? []);
        } catch (BusinessRuleViolation $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            throw $e;
        }
        $message = ($data['rooms'] ?? []) === []
            ? __(':class no longer takes part in this exam.', ['class' => $class->name])
            : __(':class: :n student(s) seated in the chosen rooms.', ['class' => $class->name, 'n' => $result['placed'] + $result['kept']]);

        if (! $request->expectsJson()) {
            return back()->with('success', $message);
        }
        $exam->refresh();

        return response()->json([
            'message' => $message,
            'html' => view('exams._class_rooms', ['exam' => $exam, 'grid' => $service->classRoomGrid($exam)])->render(),
        ]);
    }

    public function move(Request $request, ExamAllocation $allocation, ExamAllocationService $service)
    {
        $data = $request->validate(['exam_room_id' => ['required', tenant_exists('exam_rooms')]]);
        $rooms = $service->move($allocation, ExamRoom::findOrFail($data['exam_room_id']));

        return $this->planChanged($request, $allocation, $rooms, 'Student moved.');
    }

    /** Two students exchange their seats (drag a student onto another one). */
    public function swap(Request $request, ExamAllocation $allocation, ExamAllocationService $service)
    {
        $data = $request->validate(['with' => ['required', tenant_exists('exam_allocations')]]);
        $rooms = $service->swap($allocation, ExamAllocation::findOrFail($data['with']));

        return $this->planChanged($request, $allocation, $rooms, 'Seats exchanged.');
    }

    private function planChanged(Request $request, ExamAllocation $allocation, array $rooms, string $message)
    {
        if (! $request->expectsJson()) {
            return $this->done($message);
        }
        $session = ExamSession::findOrFail($allocation->exam_session_id);

        return response()->json(['message' => __($message), 'rooms' => app(ExamAllocationService::class)->roomsState($session, $rooms)]);
    }

    public function validateSession(ExamSession $exam, ExamAllocationService $service)
    {
        $service->validate($exam);

        return $this->done('Allocation validated. Attendance sheets can be printed.');
    }

    public function room(ExamRoom $room)
    {
        $room->load('session', 'classroom', 'supervisor', 'allocations.student', 'allocations.schoolClass');

        return view('exams.room', compact('room'));
    }

    public function attendance(Request $request, ExamRoom $room, AuditLogger $audit)
    {
        $data = $request->validate([
            'status' => ['array'],
            'status.*' => ['nullable', Rule::in(ExamAllocation::ATTENDANCE)],
            'supervision_report' => ['nullable', 'string', 'max:5000'],
        ]);
        foreach ($room->allocations as $allocation) {
            $status = $data['status'][$allocation->id] ?? null;
            if ($status !== $allocation->attendance_status) {
                $allocation->update(['attendance_status' => $status, 'recorded_by' => $request->user()->id]);
            }
        }
        $room->update(['supervision_report' => $data['supervision_report'] ?? $room->supervision_report]);
        $audit->log('exam.attendance_recorded', $room->session, ['room' => $room->classroom->name]);

        return $this->done('Attendance saved.');
    }

    /** Session-wide lists cover every candidate: generated in the background. */
    public function pdf(ExamSession $exam, string $sheet, \App\Application\Document\DocumentGenerator $generator)
    {
        abort_unless(in_array($sheet, self::DOCUMENTS, true), 404);
        $generator->request('exam.sheet', ['exam_id' => $exam->id, 'sheet' => $sheet], $exam->name.' — '.match ($sheet) { 'general' => __('General allocation list'), 'absents' => __('Absentees'), default => __('Supervision report') });

        return redirect()->route('generated-documents.index')->with('success', __('The document is being prepared; you will be notified when it is ready.'));
    }

    public function roomPdf(ExamRoom $room, string $sheet, PdfRenderer $pdf)
    {
        abort_unless(in_array($sheet, self::ROOM_DOCUMENTS, true), 404);
        $room->load('session.subjects', 'classroom', 'supervisor', 'allocations.student', 'allocations.schoolClass');

        return $pdf->download('pdf.exam-room-'.$sheet, ['room' => $room, 'exam' => $room->session, 'school' => $this->school()],
            'exam-'.$room->exam_session_id.'-'.str($room->classroom->name)->slug().'-'.$sheet.'.pdf');
    }

    /**
     * One step from the form: the selected rooms become the exam rooms (none selected =
     * the school's free rooms, largest first, until every candidate has a seat), then the
     * candidates are dispersed through them. An existing plan is kept and only brought up
     * to date, so nobody already seated moves. Every room's attendance list follows the plan.
     *
     * @param  list<int|string>  $classroomIds
     */
    private function planRooms(ExamSession $exam, array $classroomIds): void
    {
        $service = app(ExamAllocationService::class);
        $classroomIds = array_map('intval', $classroomIds);

        if ($classroomIds === []) {
            $service->suggestRooms($exam);
        } else {
            $candidates = $service->candidates($exam)->count();
            $selected = Classroom::whereIn('id', $classroomIds)->get();
            $seats = $selected->sum(fn ($c) => $c->examCapacity());
            if ($seats < $candidates) {
                throw ValidationException::withMessages(['rooms' => __('The selected rooms hold :seats seats for :students students: :missing seat(s) missing.', [
                    'seats' => $seats, 'students' => $candidates, 'missing' => $candidates - $seats,
                ])]);
            }
            foreach ($selected as $classroom) {
                ExamRoom::firstOrCreate(['exam_session_id' => $exam->id, 'classroom_id' => $classroom->id], ['capacity' => $classroom->examCapacity()]);
            }
            foreach ($exam->rooms()->whereNotIn('classroom_id', $classroomIds)->get() as $room) {
                $service->removeRoom($room);
            }
        }

        $exam = $exam->fresh();
        if ($service->candidates($exam)->isEmpty()) {
            return;
        }
        if ($exam->allocations()->exists()) {
            $service->sync($exam);
        } else {
            $service->allocate($exam, $exam->allocation_method ?: 'balanced');
        }
    }

    private function planMessage(ExamSession $exam): string
    {
        $seated = $exam->allocations()->count();
        if ($seated === 0) {
            return __('Saved.');
        }

        return __(':students student(s) dispersed through :rooms room(s). The attendance list of every room is ready.', [
            'students' => $seated, 'rooms' => $exam->rooms()->has('allocations')->count(),
        ]);
    }


    private function options(Request $request): array
    {
        $year = $this->year($request);

        return [
            'year' => $year,
            'periods' => AcademicPeriod::where('academic_year_id', $year->id)->orderBy('position')->get(),
            // Number of candidates per class, so that rooms can be chosen by the numbers.
            'classes' => SchoolClass::active()->withCount(['enrollments as candidates_count' => fn ($q) => $q->where('academic_year_id', $year->id)->where('status', 'active')])->orderBy('name')->get(),
            'classrooms' => Classroom::where('is_active', true)->orderBy('name')->get()->filter(fn ($c) => $c->examCapacity() > 0)->values(),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'methods' => RoomAllocator::METHODS,
        ];
    }

    /**
     * Common fields of the day (name, period, date, classes, rooms) and its papers. A new
     * day may hold several papers ("papers": subject + hours each); otherwise, and when
     * editing, the paper is the single "subjects" / "starts_at" / "ends_at" of the form.
     *
     * @return array<string,mixed> with 'papers' => list<array{subject_id:?int, starts_at:string, ends_at:string}>
     */
    private function validated(Request $request, $year, ?ExamSession $exam = null): array
    {
        $common = [
            'name' => ['required', 'string', 'max:200'],
            'academic_period_id' => ['nullable', Rule::exists('academic_periods', 'id')->where('academic_year_id', $year->id)],
            'held_on' => ['required', 'date'],
            'allocation_method' => ['required', Rule::in(RoomAllocator::METHODS)],
            'classes' => ['required', 'array', 'min:1'],
            'classes.*' => [tenant_exists('classes')],
            'rooms' => ['nullable', 'array'],
            'rooms.*' => [tenant_exists('classrooms')],
        ];

        if (! $exam && is_array($request->input('papers'))) {
            $request->merge(['papers' => array_values(array_filter($request->input('papers'), fn ($p) => is_array($p) && (($p['starts_at'] ?? '') !== '' || ($p['subject_id'] ?? '') !== '')))]);
            $data = $request->validate($common + [
                'papers' => ['required', 'array', 'min:1', 'max:8'],
                'papers.*.subject_id' => ['nullable', tenant_exists('subjects')],
                'papers.*.starts_at' => ['required', 'date_format:H:i'],
                'papers.*.ends_at' => ['required', 'date_format:H:i'],
            ], ['papers.required' => __('Add at least one paper.')]);
            $papers = array_map(fn ($p) => [
                'subject_id' => ($p['subject_id'] ?? null) ? (int) $p['subject_id'] : null,
                'starts_at' => $p['starts_at'], 'ends_at' => $p['ends_at'],
            ], $data['papers']);
        } else {
            // The "None" choice of the subject sends an empty value.
            $request->merge(['subjects' => array_values(array_filter((array) $request->input('subjects', [])))]);
            $data = $request->validate($common + [
                'starts_at' => ['required', 'date_format:H:i'],
                'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
                // One paper = one subject: a student cannot sit two subjects at the same time.
                'subjects' => ['nullable', 'array', 'max:1'],
                'subjects.*' => [tenant_exists('subjects')],
            ], ['subjects.max' => __('A paper has one subject: a student cannot sit two subjects at the same time. Create one session per subject.')]);
            $papers = [['subject_id' => isset($data['subjects'][0]) ? (int) $data['subjects'][0] : null, 'starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at']]];
        }

        $this->assertPapersFit($papers, $data, $year, $exam);
        $data['papers'] = $papers;

        return $data;
    }

    /**
     * Each paper ends after it starts, a subject is sat once a day, the papers of the day
     * do not overlap one another (the same classes sit them all), and the classes are free
     * during each paper (no other paper already saved at that time).
     */
    private function assertPapersFit(array $papers, array $data, $year, ?ExamSession $exam): void
    {
        $errors = [];
        $subjects = array_filter(array_column($papers, 'subject_id'));
        if (count($subjects) !== count(array_unique($subjects))) {
            $errors[] = __('The same subject appears twice on that day.');
        }
        foreach ($papers as $i => $paper) {
            if ($paper['ends_at'] <= $paper['starts_at']) {
                $errors[] = __('Paper :n ends before it starts (:start – :end).', ['n' => $i + 1, 'start' => $paper['starts_at'], 'end' => $paper['ends_at']]);
            }
            foreach (array_slice($papers, $i + 1, null, true) as $j => $other) {
                if ($paper['starts_at'] < $other['ends_at'] && $paper['ends_at'] > $other['starts_at']) {
                    $errors[] = __('Papers :a and :b overlap: a student cannot sit two subjects at the same time.', ['a' => $i + 1, 'b' => $j + 1]);
                }
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages([count($papers) > 1 || isset($data['papers']) ? 'papers' : 'ends_at' => $errors]);
        }

        // Nor two papers at the same time: the classes must be free during these hours.
        $clashes = [];
        foreach ($papers as $paper) {
            $clashes = array_merge($clashes, app(ExamAllocationService::class)->timeClashes(
                $year->id, $data['held_on'], $paper['starts_at'], $paper['ends_at'], array_map('intval', $data['classes']), $exam?->id,
            ));
        }
        if ($clashes !== []) {
            throw ValidationException::withMessages(['classes' => array_values(array_unique($clashes))]);
        }
    }
}
