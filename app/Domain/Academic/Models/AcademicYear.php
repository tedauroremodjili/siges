<?php

namespace App\Domain\Academic\Models;

use App\Domain\Report\Models\ReportCard;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Student\Models\Enrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lifecycle: planned → active → closed → archived.
 * Only one active year per school; a closed year is read-only for marks and
 * enrolments; an archived year is frozen for good.
 */
class AcademicYear extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const LIFECYCLE = [
        'planned' => ['active' => 'academic.manage'],
        'active' => ['planned' => 'academic.manage', 'closed' => 'academic.manage'],
        'closed' => ['archived' => 'academic.manage'],
        'archived' => [],
    ];

    protected $fillable = ['school_id', 'name', 'starts_on', 'ends_on', 'status'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function periods(): HasMany
    {
        return $this->hasMany(AcademicPeriod::class)->orderBy('position');
    }

    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class)->orderBy('starts_on');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Closed or archived: no more marks, enrolments or invoices. */
    public function isClosed(): bool
    {
        return in_array($this->status, ['closed', 'archived'], true);
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    public function assertWritable(): void
    {
        if ($this->isClosed()) {
            throw new BusinessRuleViolation(__('The academic year :year is closed.', ['year' => $this->name]));
        }
    }

    /** Only one active year per school: the current one goes back to "planned". */
    public function activate(): void
    {
        $this->transitionTo('active');
    }

    public function close(?string $reason = null): void
    {
        $this->transitionTo('closed', $reason);
    }

    /** First year number, e.g. "2026" for "2026-2027". */
    public function startYear(): string
    {
        return $this->starts_on->format('Y');
    }

    protected function guardTransition(string $from, string $to): void
    {
        if ($to === 'closed') {
            $pending = ReportCard::where('academic_year_id', $this->id)->where('is_current', true)
                ->whereIn('status', ['submitted', 'validated', 'approved'])->count();
            if ($pending > 0) {
                throw new BusinessRuleViolation(__(':count report card(s) are still in validation: publish them or send them back to draft before closing the year.', ['count' => $pending]));
            }
        }
    }

    protected function beforeTransition(string $from, string $to, ?string $reason): void
    {
        if ($to === 'active') {
            static::where('school_id', $this->school_id)->where('status', 'active')->whereKeyNot($this->id)->get()
                ->each(fn (self $other) => $other->transitionTo('planned', __('Another academic year was activated.')));
        }
    }

    protected function afterTransition(string $from, string $to, ?string $reason): void
    {
        if ($to === 'closed') {
            $this->periods()->where('status', 'open')->get()
                ->each(fn (AcademicPeriod $p) => $p->transitionTo('closed', __('Academic year closed.')));
            Enrollment::where('academic_year_id', $this->id)->where('status', 'active')->get()
                ->each(fn (Enrollment $e) => $e->transitionTo('completed', __('Academic year closed.')));
        }
    }
}
