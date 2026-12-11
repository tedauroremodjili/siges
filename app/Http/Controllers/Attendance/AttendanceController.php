<?php

namespace App\Http\Controllers\Attendance;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Attendance\Models\AttendanceRecord;
use App\Domain\Attendance\Models\AttendanceSession;
use App\Domain\Student\Models\Enrollment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request);
        $sessions = AttendanceSession::with('schoolClass', 'taker')
            ->withCount(['records as absent_count' => fn ($q) => $q->where('status', 'absent'), 'records as late_count' => fn ($q) => $q->where('status', 'late'), 'records'])
            ->where('academic_year_id', $year->id)
            ->when($request->class_id, fn ($q, $v) => $q->where('class_id', $v))
            ->orderByDesc('taken_on')->paginate(30)->withQueryString();

        return view('attendance.index', ['sessions' => $sessions, 'year' => $year, 'classes' => SchoolClass::active()->orderBy('name')->get()]);
    }

    public function create(Request $request)
    {
        $year = $this->year($request);
        $classes = SchoolClass::active()->orderBy('name')->get();
        $class = $request->filled('class_id') ? SchoolClass::findOrFail($request->integer('class_id')) : null;
        $date = $request->date('date') ?? today();
        $slot = $request->input('slot', 'day');
        $enrollments = collect();
        $existing = collect();

        if ($class) {
            $enrollments = Enrollment::with('student')->where('academic_year_id', $year->id)->where('class_id', $class->id)->where('status', 'active')
                ->get()->sortBy(fn ($e) => $e->student->last_name);
            $session = AttendanceSession::where('class_id', $class->id)->whereDate('taken_on', $date)->where('slot', $slot)->first();
            $existing = $session ? $session->records()->get()->keyBy('student_id') : collect();
        }

        return view('attendance.take', compact('year', 'classes', 'class', 'date', 'slot', 'enrollments', 'existing'));
    }

    public function store(Request $request)
    {
        $year = $this->year($request);
        $data = $request->validate([
            'class_id' => ['required', tenant_exists('classes')],
            'taken_on' => ['required', 'date', 'before_or_equal:today'],
            'slot' => ['required', 'string', 'max:40'],
            'records' => ['required', 'array'],
            'records.*.status' => ['required', Rule::in(AttendanceRecord::STATUSES)],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ]);
        $allowed = Enrollment::where('academic_year_id', $year->id)->where('class_id', $data['class_id'])->where('status', 'active')->pluck('student_id')->all();

        DB::transaction(function () use ($data, $year, $allowed, $request) {
            $session = AttendanceSession::firstOrCreate(
                ['class_id' => $data['class_id'], 'taken_on' => $data['taken_on'], 'slot' => $data['slot']],
                ['academic_year_id' => $year->id, 'taken_by' => $request->user()->id],
            );
            foreach ($data['records'] as $studentId => $r) {
                if (! in_array((int) $studentId, $allowed, true)) {
                    continue;
                }
                AttendanceRecord::updateOrCreate(
                    ['attendance_session_id' => $session->id, 'student_id' => $studentId],
                    ['status' => $r['status'], 'note' => $r['note'] ?? null],
                );
            }
        });

        return redirect()->route('attendance.index')->with('success', __('Attendance saved.'));
    }

    public function report(Request $request)
    {
        $year = $this->year($request);
        $periods = AcademicPeriod::where('academic_year_id', $year->id)->orderBy('position')->get();
        $classes = SchoolClass::active()->orderBy('name')->get();
        $class = $request->filled('class_id') ? SchoolClass::findOrFail($request->integer('class_id')) : null;
        $period = $request->filled('period_id') ? $periods->firstWhere('id', $request->integer('period_id')) : null;
        $rows = collect();

        if ($class) {
            $rows = AttendanceRecord::query()
                ->join('attendance_sessions', 'attendance_sessions.id', '=', 'student_attendance_records.attendance_session_id')
                ->where('attendance_sessions.class_id', $class->id)
                ->where('attendance_sessions.academic_year_id', $year->id)
                ->when($period, fn ($q) => $q->whereBetween('attendance_sessions.taken_on', [$period->starts_on, $period->ends_on]))
                ->selectRaw('student_attendance_records.student_id, student_attendance_records.status, count(*) as total')
                ->groupBy('student_attendance_records.student_id', 'student_attendance_records.status')
                ->get()->groupBy('student_id');
            $students = Enrollment::with('student')->where('academic_year_id', $year->id)->where('class_id', $class->id)->get()->sortBy(fn ($e) => $e->student->last_name);
            $rows = $students->map(fn ($e) => [
                'student' => $e->student,
                'counts' => collect(AttendanceRecord::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) optional($rows->get($e->student_id))->firstWhere('status', $s)?->total]),
            ]);
        }

        return view('attendance.report', compact('year', 'periods', 'classes', 'class', 'period', 'rows'));
    }
}
