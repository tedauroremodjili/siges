<?php

namespace App\Domain\Student\Models;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A student's registration for one academic year (carries the annual matricule). */
class Enrollment extends Model
{
    use BelongsToSchool, HasLifecycle;

    /** Driven by the student, promotions and the closing of the year (system transitions). */
    public const LIFECYCLE = [
        'active' => ['transferred' => null, 'left' => null, 'completed' => null],
        'transferred' => ['active' => null],
        'left' => ['active' => null],
        'completed' => [],
    ];

    protected $table = 'student_enrollments';

    /** Exam room plans that are not validated yet follow the enrolments. */
    protected static function booted(): void
    {
        static::saved(function (Enrollment $enrollment) {
            if ($enrollment->wasRecentlyCreated || $enrollment->wasChanged(['status', 'class_id'])) {
                app(\App\Application\Examination\ExamAllocationService::class)->syncForEnrollment($enrollment);
            }
        });
    }

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'class_id', 'annual_matricule', 'enrolled_on',
        'status', 'decision', 'annual_average', 'decided_by', 'decided_at',
    ];

    protected $casts = ['enrolled_on' => 'date', 'decided_at' => 'datetime', 'annual_average' => 'float'];

    public const DECISIONS = ['promoted', 'repeated', 'transferred', 'left', 'graduated'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
