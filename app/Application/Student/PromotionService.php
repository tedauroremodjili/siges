<?php

namespace App\Application\Student;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Student\Models\Enrollment;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * End-of-year decisions: promote, repeat, transfer, leave, graduate.
 * Suggestions come from the annual average; an authorised user validates the final decision.
 */
class PromotionService
{
    public function __construct(
        private readonly EnrollmentService $enrollments,
        private readonly AuditLogger $audit,
    ) {}

    public function suggest(?float $annualAverage, float $passMark, ?SchoolClass $nextClass): string
    {
        if ($annualAverage === null) {
            return 'repeated';
        }
        if ($annualAverage >= $passMark) {
            return $nextClass ? 'promoted' : 'graduated';
        }

        return 'repeated';
    }

    /**
     * @param  array<int,array{decision:string,target_class_id:?int,average:?float}>  $decisions  enrollment id => decision
     */
    public function apply(array $decisions, ?AcademicYear $nextYear): int
    {
        return DB::transaction(function () use ($decisions, $nextYear) {
            $count = 0;
            foreach ($decisions as $enrollmentId => $d) {
                $enrollment = Enrollment::with('student', 'schoolClass')->findOrFail($enrollmentId);
                if ($enrollment->decision) {
                    continue; // already decided
                }
                $decision = $d['decision'];
                if (! in_array($decision, Enrollment::DECISIONS, true)) {
                    throw new BusinessRuleViolation(__('Invalid decision.'));
                }

                $attributes = ['decision' => $decision, 'annual_average' => $d['average'] ?? null, 'decided_by' => auth()->id(), 'decided_at' => now()];
                $enrollmentStatus = in_array($decision, ['transferred', 'left'], true) ? $decision : 'completed';
                if ($enrollment->status === 'active') {
                    $enrollment->transitionTo($enrollmentStatus, __('enums.decision.'.$decision), $attributes);
                } else {
                    $enrollment->update($attributes);
                }

                if (in_array($decision, ['promoted', 'repeated'], true)) {
                    if (! $nextYear) {
                        throw new BusinessRuleViolation(__('Create the next academic year before promoting students.'));
                    }
                    $target = $decision === 'repeated'
                        ? $enrollment->schoolClass
                        : SchoolClass::findOrFail($d['target_class_id'] ?: $enrollment->schoolClass->next_class_id);
                    if (! $enrollment->student->enrollments()->where('academic_year_id', $nextYear->id)->exists()) {
                        $this->enrollments->enroll($enrollment->student, $nextYear, $target, $nextYear->starts_on->toDateString());
                    }
                } else {
                    $enrollment->student->transitionTo(match ($decision) {
                        'transferred' => 'transferred', 'graduated' => 'graduated', default => 'left',
                    }, __('enums.decision.'.$decision));
                }
                $this->audit->log('student.decision', $enrollment, ['decision' => $decision, 'average' => $d['average'] ?? null]);
                $count++;
            }

            return $count;
        });
    }
}
