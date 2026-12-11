<?php

namespace App\Domain\Report\Models;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Student\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Report card aggregate. Once published it is frozen: the snapshot keeps marks
 * and calculation rules; a correction produces a new version.
 */
class ReportCard extends Model
{
    use BelongsToSchool;

    public const FLOW = ['draft', 'submitted', 'validated', 'approved', 'published', 'archived'];

    /** status => [next status => permission] */
    public const TRANSITIONS = [
        'draft' => ['submitted' => 'reportcards.generate'],
        'submitted' => ['validated' => 'reportcards.validate', 'draft' => 'reportcards.validate'],
        'validated' => ['approved' => 'reportcards.approve', 'draft' => 'reportcards.approve'],
        'approved' => ['published' => 'reportcards.publish'],
        'published' => ['archived' => 'reportcards.publish'],
        'archived' => [],
    ];

    protected $fillable = [
        'school_id', 'academic_year_id', 'academic_period_id', 'class_id', 'student_id', 'version', 'is_current',
        'status', 'general_average', 'rank', 'class_size', 'class_average', 'best_average', 'lowest_average',
        'appreciation', 'decision', 'snapshot', 'generated_by', 'published_at', 'credits_earned', 'credits_total',
    ];

    protected $casts = [
        'snapshot' => 'array', 'is_current' => 'boolean', 'published_at' => 'datetime',
        'general_average' => 'float', 'class_average' => 'float', 'best_average' => 'float', 'lowest_average' => 'float',
        'credits_earned' => 'float', 'credits_total' => 'float',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(ReportCardDetail::class)->orderBy('id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ReportCardApproval::class)->orderBy('created_at');
    }

    public function isFrozen(): bool
    {
        return in_array($this->status, ['published', 'archived'], true);
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }
}
