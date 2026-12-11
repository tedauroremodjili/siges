<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Subject taught in a class for a year, with its year/class-specific coefficient. */
class ClassSubject extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'class_id', 'subject_id', 'coefficient', 'weekly_hours', 'teaching_unit_id'];

    protected $casts = ['coefficient' => 'float'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teachingUnit(): BelongsTo
    {
        return $this->belongsTo(TeachingUnit::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }
}
