<?php

namespace App\Domain\Academic\Models;

use App\Domain\Assessment\Enums\AssessmentStatus;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lifecycle: open ⇄ closed. A closed period accepts no new assessment and no mark. */
class AcademicPeriod extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const LIFECYCLE = [
        'open' => ['closed' => 'academic.manage'],
        'closed' => ['open' => 'grades.validate'],
    ];

    public const REASON_REQUIRED = ['open'];

    protected $fillable = ['school_id', 'academic_year_id', 'name', 'type', 'position', 'starts_on', 'ends_on', 'is_closed', 'status'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'is_closed' => 'boolean'];

    protected $attributes = ['status' => 'open', 'is_closed' => false];

    public const TYPES = ['term', 'semester', 'custom'];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    protected function guardTransition(string $from, string $to): void
    {
        if ($to === 'closed') {
            $open = Assessment::where('academic_period_id', $this->id)
                ->whereIn('status', [AssessmentStatus::Draft->value, AssessmentStatus::Submitted->value])->count();
            // When the whole year is being closed, unfinished assessments are simply frozen.
            if ($open > 0 && ! $this->academicYear->isClosed()) {
                throw new BusinessRuleViolation(__(':count assessment(s) of this period are not validated yet.', ['count' => $open]));
            }
        }
        if ($to === 'open') {
            $this->academicYear->assertWritable();
        }
    }

    protected function beforeTransition(string $from, string $to, ?string $reason): void
    {
        $this->is_closed = $to === 'closed';
    }
}
