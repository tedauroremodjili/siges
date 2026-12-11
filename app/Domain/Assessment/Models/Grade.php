<?php

namespace App\Domain\Assessment\Models;

use App\Domain\Assessment\Enums\GradeStatus;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Student\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Keeps the original mark (on the assessment's max) and its percentage conversion. */
class Grade extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'assessment_id', 'student_id', 'mark', 'percentage', 'status', 'comment', 'entered_by'];

    protected $casts = ['mark' => 'float', 'percentage' => 'float', 'status' => GradeStatus::class];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(GradeHistory::class)->latest('created_at');
    }

    /** Percentage = (Obtained Mark / Maximum Mark) × 100 */
    public static function toPercentage(?float $mark, float $max): ?float
    {
        if ($mark === null || $max <= 0) {
            return null;
        }

        return round($mark / $max * 100, 2);
    }
}
