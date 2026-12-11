<?php

namespace App\Application\Assessment;

use App\Domain\Assessment\Enums\AssessmentStatus;
use App\Domain\Assessment\Enums\GradeStatus;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Assessment\Models\Grade;
use App\Domain\Assessment\Models\GradeHistory;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Domain\Student\Models\Enrollment;
use App\Infrastructure\Audit\AuditLogger;
use App\Infrastructure\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

class GradeEntryService
{
    public function __construct(private readonly AuditLogger $audit, private readonly Outbox $outbox) {}

    /** Students expected for an assessment (active enrolments in its class and year). */
    public function participants(Assessment $assessment)
    {
        return Enrollment::with('student')
            ->where('academic_year_id', $assessment->academic_year_id)
            ->where('class_id', $assessment->class_id)
            ->where('status', 'active')
            ->get()
            ->sortBy(fn ($e) => $e->student->last_name.' '.$e->student->first_name)
            ->values();
    }

    /** A teacher only handles their own assessments; validators handle all of them. */
    public function canEdit(User $user, Assessment $assessment): bool
    {
        if ($user->isSuperAdmin() || $user->hasPermission('grades.validate')) {
            return true;
        }

        return $user->hasPermission('grades.enter')
            && $assessment->staff_member_id
            && $user->staffMember?->id === $assessment->staff_member_id;
    }

    /**
     * @param  array<int,array{mark:?string,status:string,comment:?string}>  $rows  student id => entry
     */
    public function save(Assessment $assessment, array $rows, User $user, ?string $reason = null): int
    {
        $assessment->academicYear->assertWritable();
        if ($assessment->period?->status === 'closed') {
            throw new BusinessRuleViolation(__('The period :period is closed: marks can no longer be changed.', ['period' => $assessment->period->name]));
        }
        $isCorrection = ! $assessment->status->isEditable();
        if ($isCorrection && ! $user->hasPermission('grades.validate') && ! $user->isSuperAdmin()) {
            throw new BusinessRuleViolation(__('Marks are locked once submitted. Ask a validator to reopen them.'));
        }
        if ($isCorrection && ! $reason) {
            throw new BusinessRuleViolation(__('A reason is required to correct submitted marks.'));
        }

        $allowed = $this->participants($assessment)->pluck('student_id')->all();
        $errors = [];

        $changed = DB::transaction(function () use ($assessment, $rows, $user, $reason, $allowed, &$errors) {
            $changed = 0;
            foreach ($rows as $studentId => $row) {
                if (! in_array((int) $studentId, $allowed, true)) {
                    continue;
                }
                $status = GradeStatus::tryFrom($row['status'] ?? '') ?? GradeStatus::Pending;
                $mark = ($row['mark'] ?? '') === '' || $row['mark'] === null ? null : (float) str_replace(',', '.', $row['mark']);

                if ($mark !== null && $status === GradeStatus::Pending) {
                    $status = GradeStatus::Present;
                }
                if ($status === GradeStatus::Present && $mark === null) {
                    $status = GradeStatus::Pending;
                }
                if (! $status->requiresMark()) {
                    $mark = null;
                }
                if ($mark !== null && ($mark < 0 || $mark > $assessment->max_mark)) {
                    $errors[] = __('Mark :mark is out of range (0 - :max).', ['mark' => $mark, 'max' => $assessment->max_mark]);

                    continue;
                }

                $grade = Grade::firstOrNew(['assessment_id' => $assessment->id, 'student_id' => $studentId]);
                $oldMark = $grade->exists ? $grade->mark : null;
                $oldStatus = $grade->exists ? $grade->status?->value : null;
                $comment = $row['comment'] ?? null;

                if ($grade->exists && $oldMark === $mark && $oldStatus === $status->value && $grade->comment === $comment) {
                    continue;
                }

                $grade->fill([
                    'mark' => $mark,
                    'percentage' => Grade::toPercentage($mark, $assessment->max_mark),
                    'status' => $status,
                    'comment' => $comment,
                    'entered_by' => $user->id,
                ])->save();

                if ($oldStatus !== null) {
                    GradeHistory::create([
                        'grade_id' => $grade->id, 'old_mark' => $oldMark, 'new_mark' => $mark,
                        'old_status' => $oldStatus, 'new_status' => $status->value,
                        'reason' => $reason, 'changed_by' => $user->id,
                    ]);
                }
                $changed++;
            }
            if ($reason && $changed) {
                $this->audit->log('grades.corrected', $assessment, ['count' => $changed, 'reason' => $reason]);
            }

            return $changed;
        });

        if ($errors) {
            throw new BusinessRuleViolation(__(':count mark(s) were rejected.', ['count' => count($errors)]), $errors);
        }

        return $changed;
    }

    public function transition(Assessment $assessment, AssessmentStatus $to, User $user): void
    {
        $required = $assessment->status->transitions()[$to->value] ?? null;
        if (! $required) {
            throw new BusinessRuleViolation(__('This status change is not allowed.'));
        }
        if (! $user->isSuperAdmin() && ! $user->hasPermission($required)) {
            abort(403);
        }
        if ($to === AssessmentStatus::Submitted) {
            $expected = $this->participants($assessment)->count();
            $done = $assessment->grades()->where('status', '!=', GradeStatus::Pending->value)->count();
            if ($done < $expected) {
                throw new BusinessRuleViolation(__(':missing student(s) still have no mark or status.', ['missing' => $expected - $done]));
            }
        }

        DB::transaction(function () use ($assessment, $to, $user) {
            $from = $assessment->status->value;
            $attrs = ['status' => $to];
            if ($to === AssessmentStatus::Submitted) {
                $attrs += ['submitted_by' => $user->id, 'submitted_at' => now()];
            }
            if ($to === AssessmentStatus::Validated) {
                $attrs += ['validated_by' => $user->id, 'validated_at' => now()];
            }
            $assessment->update($attrs);
            $this->audit->log('assessment.'.$to->value, $assessment, ['from' => $from]);

            if ($to === AssessmentStatus::Validated) {
                $this->outbox->record('assessment.validated', [
                    'assessment_id' => $assessment->id, 'title' => $assessment->title,
                    'teacher_user_id' => $assessment->teacher?->user_id,
                ]);
            }
        });
    }
}
