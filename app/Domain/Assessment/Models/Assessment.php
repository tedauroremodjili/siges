<?php

namespace App\Domain\Assessment\Models;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Assessment\Enums\AssessmentStatus;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Staff\Models\StaffMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'academic_year_id', 'academic_period_id', 'assessment_category_id', 'class_id', 'subject_id',
        'staff_member_id', 'title', 'description', 'held_on', 'max_mark', 'coefficient', 'status',
        'submitted_by', 'submitted_at', 'validated_by', 'validated_at',
    ];

    protected $casts = [
        'held_on' => 'date', 'max_mark' => 'float', 'coefficient' => 'float',
        'submitted_at' => 'datetime', 'validated_at' => 'datetime',
        'status' => AssessmentStatus::class,
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssessmentCategory::class, 'assessment_category_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
