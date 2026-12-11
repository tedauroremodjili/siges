<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Examination\Models\ExamAllocation;
use App\Domain\Examination\Models\ExamSession;
use App\Domain\Localization\Models\Announcement;
use App\Domain\Report\Models\ReportCard;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Student;
use App\Domain\Timetable\Models\TimetableEntry;
use App\Http\Controllers\Controller;
use App\Infrastructure\PDF\PdfRenderer;
use Illuminate\Http\Request;

/** Students and parents only see their own (or their children's) published information. */
class PortalController extends Controller
{
    /** Overview: one sheet per child with the key figures, and a way into every page. */
    public function index(Request $request)
    {
        $modules = $this->modules($request);
        $children = $this->children($request, function (Student $s, ?Enrollment $enrollment) use ($modules) {
            $invoices = $modules['finance'] ? $this->invoices($s) : collect();
            $exams = $modules['exams'] && $enrollment ? $this->examSchedule($s, $enrollment)['rows'] : collect();

            return [
                'balance' => $invoices->sum(fn ($i) => $i->balance()),
                'invoices' => $invoices->count(),
                'last_card' => $modules['report_cards'] ? $this->publishedCards($s)->first() : null,
                'next_exam' => $exams->first(fn ($row) => ! $row['done']),
                'lessons_today' => $modules['timetable'] && $enrollment
                    ? TimetableEntry::with('subject', 'classroom')->where('academic_year_id', $enrollment->academic_year_id)
                        ->where('class_id', $enrollment->class_id)->where('day_of_week', now()->dayOfWeekIso)->orderBy('starts_at')->get()
                    : collect(),
            ];
        });

        $audience = $request->user()->hasRole('parent') ? 'parents' : 'students';
        $announcements = ! $modules['services'] ? collect()
            : Announcement::with('translations')->whereIn('audience', ['all', $audience])->whereNotNull('published_at')->latest('published_at')->limit(5)->get();

        return view('portal.index', compact('children', 'announcements', 'modules'));
    }

    /** Exam timetable of the evaluation, with the room and seat of every paper. */
    public function exams(Request $request)
    {
        abort_unless($request->user()->can('exams.view_own'), 403);
        $children = $this->children($request, fn (Student $s, ?Enrollment $e) => [
            'exams' => $e ? $this->examSchedule($s, $e) : ['evaluation' => null, 'rows' => collect()],
        ]);

        return view('portal.exams', compact('children'));
    }

    /** Weekly timetable of the class, as a grid (time slots × days). */
    public function timetable(Request $request)
    {
        abort_unless($this->school()->moduleEnabled('timetable'), 404);
        $children = $this->children($request, function (Student $s, ?Enrollment $e) {
            $entries = $e ? TimetableEntry::with('subject', 'teacher', 'classroom')->where('academic_year_id', $e->academic_year_id)
                ->where('class_id', $e->class_id)->orderBy('day_of_week')->orderBy('starts_at')->get() : collect();

            return [
                'days' => $entries->pluck('day_of_week')->unique()->sort()->values(),
                'slots' => $entries->map(fn ($x) => substr($x->starts_at, 0, 5).'–'.substr($x->ends_at, 0, 5))->unique()->sort()->values(),
                'grid' => $entries->groupBy(fn ($x) => substr($x->starts_at, 0, 5).'–'.substr($x->ends_at, 0, 5))->map(fn ($g) => $g->keyBy('day_of_week')),
            ];
        });

        return view('portal.timetable', compact('children'));
    }

    /** Published report cards, to read and download. */
    public function reportCards(Request $request)
    {
        abort_unless($this->school()->moduleEnabled('report_cards'), 404);
        $children = $this->children($request, fn (Student $s) => ['cards' => $this->publishedCards($s)]);

        return view('portal.report-cards', compact('children'));
    }

    /** Invoices and what is left to pay. */
    public function fees(Request $request)
    {
        abort_unless($this->school()->moduleEnabled('finance'), 404);
        $children = $this->children($request, fn (Student $s) => ['invoices' => $this->invoices($s)]);

        return view('portal.fees', compact('children'));
    }

    /** What the school opened to students and parents. */
    private function modules(Request $request): array
    {
        $school = $this->school();

        return [
            'report_cards' => $school->moduleEnabled('report_cards'),
            'finance' => $school->moduleEnabled('finance'),
            'timetable' => $school->moduleEnabled('timetable'),
            'services' => $school->moduleEnabled('services'),
            // A permission of the exams module: a school can withdraw it from its Student / Parent roles.
            'exams' => $request->user()->can('exams.view_own'),
        ];
    }

    /**
     * The student (or each child of a parent) with his enrolment of the year, plus what
     * the page needs.
     *
     * @param  callable(Student, ?Enrollment): array  $extra
     */
    private function children(Request $request, callable $extra)
    {
        $year = $this->year($request, false);

        return $this->students($request)->map(function (Student $s) use ($year, $extra) {
            $enrollment = $year ? $s->enrollments()->with('schoolClass')->where('academic_year_id', $year->id)->first() : null;

            return ['student' => $s, 'enrollment' => $enrollment] + $extra($s, $enrollment);
        });
    }

    private function publishedCards(Student $s)
    {
        return $s->reportCards()->with('period', 'academicYear')->where('is_current', true)->whereIn('status', ['published', 'archived'])->latest('published_at')->get();
    }

    private function invoices(Student $s)
    {
        return $s->invoices()->with('academicYear')->where('status', '!=', 'cancelled')->latest()->get();
    }

    public function reportCardPdf(Request $request, ReportCard $reportCard, PdfRenderer $pdf)
    {
        abort_unless($this->school()->moduleEnabled('report_cards'), 403);
        abort_unless($this->students($request)->contains('id', $reportCard->student_id) && $reportCard->isFrozen(), 403);
        $reportCard->load('student', 'schoolClass.mainTeacher', 'period', 'academicYear', 'details');

        return $pdf->download('pdf.report-card', ['cards' => collect([$reportCard]), 'school' => $this->school()], 'report-card-'.$reportCard->student->matricule.'.pdf');
    }

    /** The student's exam timetable of the evaluation, with his room and seat for every paper, to print. */
    public function examsPdf(Request $request, Student $student, PdfRenderer $pdf)
    {
        abort_unless($request->user()->can('exams.view_own'), 403);
        abort_unless($this->students($request)->contains('id', $student->id), 403);
        $year = $this->year($request, false);
        $enrollment = $year ? $student->enrollments()->with('schoolClass')->where('academic_year_id', $year->id)->first() : null;
        abort_unless($enrollment, 404);
        $schedule = $this->examSchedule($student, $enrollment);
        abort_if($schedule['rows']->isEmpty(), 404);

        return $pdf->download('pdf.exam-convocation', [
            'school' => $this->school(), 'student' => $student, 'enrollment' => $enrollment,
            'evaluation' => $schedule['evaluation'], 'exams' => $schedule['rows'],
        ], 'exams-'.$student->matricule.'.pdf');
    }

    /**
     * The student's exam timetable for the whole evaluation (a period: first term exams…):
     * every paper of the evaluation, the ones already sat included, so that the student
     * knows all his rooms from the start and the list never disappears halfway.
     * The evaluation shown is the one of the next paper, or the last one once all are over.
     * The room is given as soon as the school has placed the student; it is marked
     * "to be confirmed" until the room plan is validated.
     *
     * @return array{evaluation: ?string, rows: \Illuminate\Support\Collection<int, array{session: ExamSession, allocation: ?ExamAllocation, done: bool, confirmed: bool}>}
     */
    private function examSchedule(Student $student, Enrollment $enrollment): array
    {
        $sessions = ExamSession::with('subjects', 'period')
            ->where('academic_year_id', $enrollment->academic_year_id)
            ->whereIn('status', ['allocated', 'validated', 'completed', 'archived'])
            ->where(fn ($q) => $q->whereHas('classes', fn ($c) => $c->where('classes.id', $enrollment->class_id))
                ->orWhereHas('allocations', fn ($a) => $a->where('student_id', $student->id)))
            ->orderBy('held_on')->orderBy('starts_at')
            ->get();
        if ($sessions->isEmpty()) {
            return ['evaluation' => null, 'rows' => collect()];
        }

        // Each paper belongs to its period, or else to the period its date falls in.
        $periods = AcademicPeriod::where('academic_year_id', $enrollment->academic_year_id)->get();
        $periodOf = fn (ExamSession $s) => $s->period
            ?? $periods->first(fn (AcademicPeriod $p) => $p->starts_on && $p->ends_on && $s->held_on->between($p->starts_on, $p->ends_on));
        $keyOf = fn (ExamSession $s) => $periodOf($s)?->id ?? 0;

        $next = $sessions->first(fn (ExamSession $s) => ! $s->held_on->isBefore(today())) ?? $sessions->last();
        $current = $sessions->filter(fn (ExamSession $s) => $keyOf($s) === $keyOf($next))->values();

        $seats = ExamAllocation::with('room.classroom')
            ->where('student_id', $student->id)
            ->whereIn('exam_session_id', $current->pluck('id'))
            ->get()->keyBy('exam_session_id');

        return [
            'evaluation' => $periodOf($next)?->name,
            'rows' => $current->map(fn (ExamSession $session) => [
                'session' => $session,
                'allocation' => $seats->get($session->id),
                'done' => $session->held_on->isBefore(today()) || in_array($session->status, ['completed', 'archived'], true),
                'confirmed' => $session->isLocked(),
            ]),
        ];
    }

    private function students(Request $request)
    {
        $user = $request->user();
        $ids = collect();
        if ($user->student) {
            $ids->push($user->student->id);
        }
        if ($user->guardian) {
            $ids = $ids->merge($user->guardian->students()->pluck('students.id'));
        }

        return Student::whereIn('id', $ids->unique())->orderBy('first_name')->get();
    }
}
