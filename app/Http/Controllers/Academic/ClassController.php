<?php

namespace App\Http\Controllers\Academic;

use App\Domain\Academic\Models\ClassSubject;
use App\Domain\Academic\Models\EducationalLevel;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Staff\Models\TeacherAssignment;
use App\Domain\Student\Models\Enrollment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request, false);
        $classes = SchoolClass::with('level', 'mainTeacher')
            ->when(! $request->boolean('archived'), fn ($q) => $q->active())
            ->withCount(['enrollments as students_count' => fn ($q) => $q->where('academic_year_id', $year?->id)->where('status', 'active')])
            ->orderBy('name')->get();

        return view('academic.classes.index', compact('classes', 'year'));
    }

    public function create()
    {
        return view('academic.classes.form', ['class' => new SchoolClass(['capacity' => 40])] + $this->options());
    }

    public function store(Request $request)
    {
        $class = SchoolClass::create($this->validated($request));

        return redirect()->route('classes.show', $class)->with('success', __('Saved.'));
    }

    public function show(Request $request, SchoolClass $class)
    {
        $year = $this->year($request);
        $enrollments = Enrollment::with('student')->where('class_id', $class->id)->where('academic_year_id', $year->id)
            ->get()->sortBy(fn ($e) => $e->student->last_name);
        $subjects = ClassSubject::with('subject')->where('class_id', $class->id)->where('academic_year_id', $year->id)->get();
        $assignments = TeacherAssignment::with('teacher')->where('class_id', $class->id)->where('academic_year_id', $year->id)->get()->keyBy('subject_id');
        $stats = [
            'boys' => $enrollments->where('status', 'active')->filter(fn ($e) => $e->student->gender === 'M')->count(),
            'girls' => $enrollments->where('status', 'active')->filter(fn ($e) => $e->student->gender === 'F')->count(),
            'active' => $enrollments->where('status', 'active')->count(),
        ];

        return view('academic.classes.show', [
            'class' => $class->load('level', 'mainTeacher', 'nextClass'),
            'year' => $year, 'enrollments' => $enrollments, 'subjects' => $subjects, 'assignments' => $assignments, 'stats' => $stats,
            'allSubjects' => Subject::where('is_active', true)->whereNotIn('id', $subjects->pluck('subject_id'))->orderBy('name')->get(),
        ]);
    }

    public function edit(SchoolClass $class)
    {
        return view('academic.classes.form', compact('class') + $this->options());
    }

    public function update(Request $request, SchoolClass $class)
    {
        $class->update($this->validated($request, $class));

        return redirect()->route('classes.show', $class)->with('success', __('Saved.'));
    }

    public function destroy(SchoolClass $class)
    {
        $class->update(['is_archived' => ! $class->is_archived]);

        return $this->done($class->is_archived ? 'Class archived.' : 'Class restored.');
    }

    public function addSubject(Request $request, SchoolClass $class)
    {
        $year = $this->year($request);
        $data = $request->validate([
            'subject_id' => ['required', tenant_exists('subjects'), Rule::unique('class_subjects')->where('class_id', $class->id)->where('academic_year_id', $year->id)],
            'coefficient' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'weekly_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
        ]);
        $subject = Subject::findOrFail($data['subject_id']);
        ClassSubject::create([
            'academic_year_id' => $year->id, 'class_id' => $class->id, 'subject_id' => $subject->id,
            'coefficient' => $data['coefficient'] ?? $subject->coefficient, 'weekly_hours' => $data['weekly_hours'] ?? $subject->weekly_hours,
        ]);

        return $this->done('Subject added to the class.');
    }

    public function updateSubject(Request $request, ClassSubject $classSubject)
    {
        $classSubject->update($request->validate([
            'coefficient' => ['required', 'numeric', 'min:0', 'max:100'],
            'weekly_hours' => ['required', 'integer', 'min:0', 'max:60'],
        ]));

        return $this->done();
    }

    public function removeSubject(ClassSubject $classSubject)
    {
        $classSubject->delete();

        return $this->done('Deleted.');
    }

    private function options(): array
    {
        return [
            'levels' => EducationalLevel::orderBy('position')->get(),
            'teachers' => StaffMember::teachers()->orderBy('last_name')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request, ?SchoolClass $class = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:80', tenant_unique('classes', 'name', $class?->id)],
            'code' => ['nullable', 'string', 'max:20'],
            'educational_level_id' => ['nullable', tenant_exists('educational_levels')],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'main_teacher_id' => ['nullable', tenant_exists('staff_members')],
            'next_class_id' => ['nullable', tenant_exists('classes'), Rule::notIn([$class?->id])],
        ]);
    }
}
