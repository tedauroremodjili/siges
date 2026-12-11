<?php

namespace App\Domain\Examination\Models;

use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lifecycle: draft → allocated → validated → completed → archived.
 * Allocation is done by the allocation service; resetting goes back to draft;
 * a validated session can be unlocked (with a reason) while not completed.
 */
class ExamSession extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const LIFECYCLE = [
        'draft' => ['allocated' => null],
        'allocated' => ['draft' => 'exams.manage', 'validated' => 'exams.manage'],
        'validated' => ['allocated' => 'exams.manage', 'completed' => 'exams.manage'],
        'completed' => ['archived' => 'exams.manage'],
        'archived' => [],
    ];

    public const REASON_REQUIRED = ['validated>allocated'];

    protected $attributes = ['status' => 'draft'];

    protected $fillable = [
        'school_id', 'academic_year_id', 'academic_period_id', 'name', 'held_on', 'starts_at', 'ends_at',
        'allocation_method', 'allocation_seed', 'allocated_at', 'allocated_by', 'status',
    ];

    protected $casts = ['held_on' => 'date', 'allocated_at' => 'datetime'];

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'exam_classes', 'exam_session_id', 'class_id');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'exam_subjects');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(ExamRoom::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ExamAllocation::class);
    }

    /** Rooms chosen per class (plan by class). Empty for a fully automatic plan. */
    public function classRooms(): HasMany
    {
        return $this->hasMany(ExamClassRoom::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    public function isLocked(): bool
    {
        return in_array($this->status, ['validated', 'completed', 'archived'], true);
    }

    protected function guardTransition(string $from, string $to): void
    {
        if ($to === 'validated') {
            $expected = app(\App\Application\Examination\ExamAllocationService::class)->candidates($this)->count();
            $allocated = $this->allocations()->count();
            if ($allocated === 0 || $allocated < $expected) {
                throw new BusinessRuleViolation(__(':missing student(s) are not allocated to a room.', ['missing' => max($expected - $allocated, 0) ?: $expected]));
            }
            foreach ($this->rooms()->with('classroom')->withCount('allocations')->get() as $room) {
                if ($room->allocations_count > $room->capacity) {
                    throw new BusinessRuleViolation(__('Room :room exceeds its capacity.', ['room' => $room->classroom->name]));
                }
            }
        }
        if ($to === 'completed' && $this->held_on && $this->held_on->isFuture()) {
            throw new BusinessRuleViolation(__('The examination has not taken place yet.'));
        }
    }

    protected function beforeTransition(string $from, string $to, ?string $reason): void
    {
        if ($to === 'draft') {
            $this->allocations()->delete();
            $this->forceFill(['allocated_at' => null, 'allocated_by' => null]);
        }
    }

    protected function afterTransition(string $from, string $to, ?string $reason): void
    {
        // An unlocked plan catches up with the enrolment changes made while it was locked.
        if ($from === 'validated' && $to === 'allocated') {
            app(\App\Application\Examination\ExamAllocationService::class)->sync($this);
        }
    }

    public function timeRange(): string
    {
        return substr($this->starts_at, 0, 5).' – '.substr($this->ends_at, 0, 5);
    }
}
