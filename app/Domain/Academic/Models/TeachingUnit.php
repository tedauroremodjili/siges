<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Higher education: teaching unit (UE) of a class for a year, carrying ECTS credits. */
class TeachingUnit extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'class_id', 'academic_period_id', 'code', 'name', 'credits', 'pass_mark', 'eliminatory_mark', 'position'];

    protected $casts = ['credits' => 'float', 'pass_mark' => 'float', 'eliminatory_mark' => 'float'];

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    /** Units counted for a period: those of the period plus year-long ones; all of them for the annual result. */
    public function scopeForPeriod($query, ?AcademicPeriod $period)
    {
        return $period ? $query->where(fn ($q) => $q->whereNull('academic_period_id')->orWhere('academic_period_id', $period->id)) : $query;
    }
}
