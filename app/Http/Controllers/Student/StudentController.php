<?php

namespace App\Http\Controllers\Student;

use App\Application\Student\EnrollmentService;
use App\Application\Student\StudentAccountService;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Document\Models\Document;
use App\Domain\Student\Models\DisciplinaryNote;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Guardian;
use App\Domain\Student\Models\Student;
use App\Http\Controllers\Controller;
use App\Infrastructure\Audit\AuditLogger;
use App\Infrastructure\Storage\PhotoStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $year = $this->year($request, false);
        $students = $this->query($request, $year)->paginate(30)->withQueryString();

        return view('students.index', [
            'students' => $students, 'year' => $year,
            'classes' => SchoolClass::active()->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request)
    {
        $year = $this->year($request, false);
        $rows = $this->query($request, $year)->get();

        $lines = $rows->map(function ($s) use ($year) {
            $e = $year ? $s->enrollments->firstWhere('academic_year_id', $year->id) : null;

            return [$s->matricule, $e?->annual_matricule, $s->last_name, $s->first_name, $s->gender, $s->birth_date?->toDateString(), $s->birth_place, $e?->schoolClass?->name, $s->phone, $s->email, $s->status];
        });

        return \App\Infrastructure\Spreadsheet\TableExport::download('students-'.now()->format('Ymd'), __('Students'),
            ['matricule', 'annual_matricule', 'last_name', 'first_name', 'gender', 'birth_date', 'birth_place', 'class', 'phone', 'email', 'status'],
            $lines, $request->input('format') === 'csv' ? 'csv' : 'xlsx');
    }

    private function query(Request $request, ?AcademicYear $year)
    {
        return Student::with(['enrollments' => fn ($q) => $q->with('schoolClass')])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('last_name', 'ilike', "%$s%")->orWhere('first_name', 'ilike', "%$s%")->orWhere('matricule', 'ilike', "%$s%")))
            ->when($request->class_id && $year, fn ($q) => $q->whereHas('enrollments', fn ($e) => $e->where('academic_year_id', $year->id)->where('class_id', $request->integer('class_id'))))
            ->when($request->status, fn ($q, $st) => $q->where('status', $st), fn ($q) => $q->where('status', '!=', 'archived'))
            ->orderBy('last_name')->orderBy('first_name');
    }

    public function create(Request $request)
    {
        $year = $this->year($request);

        return view('students.form', [
            'student' => new Student, 'year' => $year,
            'years' => AcademicYear::where('status', '!=', 'closed')->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, EnrollmentService $service)
    {
        $data = $this->validated($request);
        $enrol = $request->validate([
            'academic_year_id' => ['required', tenant_exists('academic_years')],
            'class_id' => ['required', tenant_exists('classes')],
            'guardian.full_name' => ['nullable', 'string', 'max:160'],
            'guardian.relationship' => ['nullable', 'string', 'max:40'],
            'guardian.phone' => ['nullable', 'string', 'max:40'],
            'guardian.email' => ['nullable', 'email'],
            'guardian.address' => ['nullable', 'string', 'max:255'],
            'guardian.occupation' => ['nullable', 'string', 'max:120'],
        ]);
        $data['photo_path'] = app(PhotoStore::class)->apply($request, null, $this->school()->id, 'photos');
        unset($data['photo'], $data['remove_photo']);

        $student = $service->register($data, $enrol['guardian'] ?? null, AcademicYear::findOrFail($enrol['academic_year_id']), SchoolClass::findOrFail($enrol['class_id']));

        return redirect()->route('students.show', $student)->with('success', __('Student registered with matricule :m.', ['m' => $student->matricule]));
    }

    public function show(Student $student)
    {
        $student->load(['guardians', 'enrollments.schoolClass', 'enrollments.academicYear', 'documents.uploader', 'disciplinaryNotes.author',
            'reportCards' => fn ($q) => $q->where('is_current', true)->with('period', 'academicYear')->latest(),
            'invoices' => fn ($q) => $q->with('academicYear')->latest()]);

        return view('students.show', [
            'student' => $student,
            'years' => AcademicYear::where('status', '!=', 'closed')->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::active()->orderBy('name')->get(),
            'photo' => photo_src($student->photo_path),
            'categories' => Document::CATEGORIES,
        ]);
    }

    /** Gives the student a portal access (login: matricule). The password is shown once. */
    public function createAccount(Student $student, StudentAccountService $accounts, AuditLogger $audit)
    {
        $password = $accounts->create($student);
        $audit->log('student.account_created', $student);

        return back()->with('success', __('Student access created.'))
            ->with('student_credentials', ['matricule' => $student->matricule, 'password' => $password]);
    }

    public function resetAccount(Student $student, StudentAccountService $accounts, AuditLogger $audit)
    {
        $password = $accounts->resetPassword($student);
        $audit->log('student.account_reset', $student);

        return back()->with('success', __('New password generated.'))
            ->with('student_credentials', ['matricule' => $student->matricule, 'password' => $password]);
    }

    public function edit(Student $student)
    {
        return view('students.form', ['student' => $student, 'year' => null, 'years' => collect(), 'classes' => collect()]);
    }

    public function update(Request $request, Student $student, AuditLogger $audit)
    {
        $data = $this->validated($request, $student);
        $data['photo_path'] = app(PhotoStore::class)->apply($request, $student->photo_path, $this->school()->id, 'photos');
        unset($data['photo'], $data['remove_photo']);
        $student->update($data);
        $audit->log('student.updated', $student);

        return redirect()->route('students.show', $student)->with('success', __('Saved.'));
    }

    public function destroy(Request $request, Student $student)
    {
        $student->transitionTo('archived', $request->input('reason'));

        return redirect()->route('students.index')->with('success', __('Student record archived.'));
    }

    public function enroll(Request $request, Student $student, EnrollmentService $service)
    {
        $data = $request->validate([
            'academic_year_id' => ['required', tenant_exists('academic_years')],
            'class_id' => ['required', tenant_exists('classes')],
        ]);
        $service->enroll($student, AcademicYear::findOrFail($data['academic_year_id']), SchoolClass::findOrFail($data['class_id']));

        return $this->done('Student enrolled.');
    }

    public function changeClass(Request $request, Enrollment $enrollment, EnrollmentService $service)
    {
        $data = $request->validate(['class_id' => ['required', tenant_exists('classes')]]);
        $service->changeClass($enrollment, SchoolClass::findOrFail($data['class_id']));

        return $this->done('Class changed.');
    }

    public function transfer(Request $request, Student $student, EnrollmentService $service)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $service->transferOut($student, $data['reason'] ?? null);

        return $this->done('Student transferred.');
    }

    public function addGuardian(Request $request, Student $student)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'relationship' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:120'],
        ]);
        $guardian = Guardian::create($data);
        $student->guardians()->attach($guardian->id, ['is_primary' => $student->guardians()->doesntExist()]);

        return $this->done('Guardian added.');
    }

    public function addNote(Request $request, Student $student)
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:2000'], 'noted_on' => ['required', 'date']]);
        DisciplinaryNote::create($data + [
            'student_id' => $student->id, 'author_id' => $request->user()->id,
            'academic_year_id' => AcademicYear::where('status', 'active')->value('id'),
        ]);

        return $this->done('Note added.');
    }

    private function validated(Request $request, ?Student $student = null): array
    {
        $data = $request->validate([
            'matricule' => ['nullable', 'string', 'max:40', tenant_unique('students', 'matricule', $student?->id)],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'gender' => ['nullable', Rule::in(['M', 'F'])],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'birth_place' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email'],
            'administrative_notes' => ['nullable', 'string', 'max:2000'],
            'photo' => PhotoStore::RULES,
            'remove_photo' => ['nullable', 'boolean'],
        ]);
        if ($student && empty($data['matricule'])) {
            unset($data['matricule']); // the permanent matricule is never blanked
        }

        return $data;
    }
}
