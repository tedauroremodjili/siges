<?php

namespace App\Application\Student;

use App\Application\Finance\BillingService;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Tenancy\TenantContext;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Guardian;
use App\Domain\Student\Models\Student;
use App\Infrastructure\Audit\AuditLogger;
use App\Infrastructure\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly MatriculeGenerator $matricules,
        private readonly BillingService $billing,
        private readonly AuditLogger $audit,
        private readonly Outbox $outbox,
    ) {}

    /** Register a new student, its guardian and its enrolment for the year. */
    public function register(array $studentData, ?array $guardianData, AcademicYear $year, SchoolClass $class): Student
    {
        return DB::transaction(function () use ($studentData, $guardianData, $year, $class) {
            $school = $this->tenant->require();
            $studentData['matricule'] = ($studentData['matricule'] ?? null) ?: $this->matricules->permanent($school, $year, (string) ($studentData['last_name'] ?? ''), (string) ($studentData['first_name'] ?? ''));
            $student = Student::create($studentData);

            if ($guardianData && ! empty($guardianData['full_name'])) {
                $guardian = Guardian::create($guardianData);
                $student->guardians()->attach($guardian->id, ['is_primary' => true]);
            }

            $this->enroll($student, $year, $class);

            return $student;
        });
    }

    /** Enrol (or re-enrol) an existing student for a year. */
    public function enroll(Student $student, AcademicYear $year, SchoolClass $class, ?string $date = null): Enrollment
    {
        $year->assertWritable();
        $existing = $student->enrollments()->where('academic_year_id', $year->id)->first();
        if ($existing && in_array($existing->status, ['transferred', 'left'], true)) {
            return $this->readmit($student, $existing, $class);
        }
        if ($existing) {
            throw new BusinessRuleViolation(__('This student is already enrolled for :year.', ['year' => $year->name]));
        }
        $count = $class->activeEnrollments($year->id)->count();
        if ($count >= $class->capacity) {
            throw new BusinessRuleViolation(__('Class :class is full (:capacity places).', ['class' => $class->name, 'capacity' => $class->capacity]));
        }

        return DB::transaction(function () use ($student, $year, $class, $date) {
            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'class_id' => $class->id,
                'annual_matricule' => $this->matricules->annual($this->tenant->require(), $year, (string) $student->last_name, (string) $student->first_name),
                'enrolled_on' => $date ?? now()->toDateString(),
                'status' => 'active',
            ]);
            $student->transitionTo('active', __('Enrolled for :year.', ['year' => $year->name]));
            $this->billing->invoiceEnrollment($enrollment);
            $this->outbox->record('student.enrolled', [
                'student_id' => $student->id, 'name' => $student->full_name, 'class' => $class->name,
            ]);

            return $enrollment;
        });
    }

    /** A student who left during the year comes back: the same enrolment (and annual matricule) is reopened. */
    private function readmit(Student $student, Enrollment $enrollment, SchoolClass $class): Enrollment
    {
        return DB::transaction(function () use ($student, $enrollment, $class) {
            $enrollment->transitionTo('active', __('Re-admitted.'), ['class_id' => $class->id, 'decision' => null, 'decided_by' => null, 'decided_at' => null]);
            $student->transitionTo('active', __('Re-admitted.'));

            return $enrollment;
        });
    }

    /** Move the student to another class within the same year. */
    public function changeClass(Enrollment $enrollment, SchoolClass $class): void
    {
        if ($class->activeEnrollments($enrollment->academic_year_id)->count() >= $class->capacity) {
            throw new BusinessRuleViolation(__('Class :class is full (:capacity places).', ['class' => $class->name, 'capacity' => $class->capacity]));
        }
        $old = $enrollment->schoolClass->name;
        $enrollment->update(['class_id' => $class->id]);
        $this->audit->log('student.class_changed', $enrollment, ['from' => $old, 'to' => $class->name]);
    }

    /** Transfer out of the school. */
    public function transferOut(Student $student, ?string $reason = null): void
    {
        DB::transaction(function () use ($student, $reason) {
            $student->transitionTo('transferred', $reason ?: __('Transferred to another school.'));
        });
    }
}
