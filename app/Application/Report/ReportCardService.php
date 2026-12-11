<?php

namespace App\Application\Report;

use App\Application\Grading\ClassResultsService;
use App\Domain\Academic\Models\AcademicPeriod;
use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Assessment\Models\Assessment;
use App\Domain\Identity\Models\User;
use App\Domain\Report\Models\ReportCard;
use App\Domain\School\Models\School;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Infrastructure\Audit\AuditLogger;
use App\Infrastructure\Outbox\Outbox;
use Illuminate\Support\Facades\DB;

class ReportCardService
{
    public function __construct(
        private readonly ClassResultsService $results,
        private readonly AuditLogger $audit,
        private readonly Outbox $outbox,
    ) {}

    /**
     * Generate (or regenerate drafts of) the report cards of a class.
     * Cards in validation are skipped; published cards are only replaced when
     * $correction is true, which creates a new version and keeps the old one.
     *
     * @return array{created:int, regenerated:int, skipped:int, versioned:int}
     */
    public function generate(School $school, SchoolClass $class, AcademicYear $year, ?AcademicPeriod $period, User $user, bool $correction = false): array
    {
        $results = $this->results->compute($school, $class, $year, $period, true);
        if ($results['assessment_count'] === 0) {
            throw new BusinessRuleViolation(__('No validated assessment for this class and period yet.'));
        }
        $counts = ['created' => 0, 'regenerated' => 0, 'skipped' => 0, 'versioned' => 0];

        $marks = $this->marksBySubject($class, $year, $period);

        DB::transaction(function () use ($results, $school, $class, $year, $period, $user, $correction, $marks, &$counts) {
            foreach ($results['students'] as $studentId => $row) {
                $current = ReportCard::where('student_id', $studentId)->where('academic_year_id', $year->id)
                    ->where('academic_period_id', $period?->id)->where('is_current', true)->first();

                $version = 1;
                if ($current) {
                    if ($current->status === 'draft') {
                        $version = $current->version;
                        $current->delete();
                        $counts['regenerated']++;
                    } elseif ($current->isFrozen() && $correction) {
                        $version = $current->version + 1;
                        $current->update(['is_current' => false]);
                        $this->audit->log('report_card.superseded', $current, ['new_version' => $version]);
                        $counts['versioned']++;
                    } else {
                        $counts['skipped']++;

                        continue;
                    }
                } else {
                    $counts['created']++;
                }

                $card = ReportCard::create([
                    'academic_year_id' => $year->id,
                    'academic_period_id' => $period?->id,
                    'class_id' => $class->id,
                    'student_id' => $studentId,
                    'version' => $version,
                    'is_current' => true,
                    'status' => 'draft',
                    'general_average' => $row['general'],
                    'rank' => $row['rank'],
                    'class_size' => $results['stats']['size'],
                    'class_average' => $results['stats']['class_average'],
                    'best_average' => $results['stats']['best'],
                    'lowest_average' => $results['stats']['lowest'],
                    'appreciation' => $this->appreciation($row['general'], $results['scale']),
                    'decision' => $period ? null : $this->annualDecision($school, $results, $row),
                    'credits_earned' => $row['credits_earned'] ?? null,
                    'credits_total' => $row['credits_total'] ?? null,
                    'snapshot' => $this->snapshot($results, $row, $marks, $studentId),
                    'generated_by' => $user->id,
                ]);

                foreach ($results['subjects'] as $subjectId => $subject) {
                    $s = $row['subjects'][$subjectId];
                    $card->details()->create([
                        'subject_id' => $subjectId,
                        'subject_name' => $subject['name'],
                        'coefficient' => $subject['coefficient'],
                        'category_averages' => $s['categories'],
                        'average' => $s['average'],
                        'weighted_points' => $s['points'],
                        'rank' => $s['rank'] ?? null,
                        'teacher_name' => $subject['teacher'],
                        'appreciation' => $this->appreciation($s['average'], $results['scale']),
                    ]);
                }
            }
            $this->audit->log('report_cards.generated', $class, ['period' => $period?->name ?? 'annual', 'counts' => $counts]);
        });

        return $counts;
    }

    public function transition(ReportCard $card, string $to, User $user, ?string $comment = null): void
    {
        $required = ReportCard::TRANSITIONS[$card->status][$to] ?? null;
        if (! $required) {
            throw new BusinessRuleViolation(__('This status change is not allowed.'));
        }
        if (! $user->isSuperAdmin() && ! $user->hasPermission($required)) {
            abort(403);
        }
        DB::transaction(function () use ($card, $to, $user, $comment) {
            $from = $card->status;
            $card->update(['status' => $to] + ($to === 'published' ? ['published_at' => now()] : []));
            $card->approvals()->create(['from_status' => $from, 'to_status' => $to, 'user_id' => $user->id, 'comment' => $comment]);
            if (in_array($to, ['validated', 'approved', 'published'], true)) {
                $this->audit->log('report_card.'.$to, $card, ['from' => $from]);
            }
            if ($to === 'published') {
                $this->outbox->record('report_card.published', [
                    'report_card_id' => $card->id, 'student_id' => $card->student_id,
                    'period' => $card->period?->name ?? __('Annual'),
                ]);
            }
        });
    }

    /** Apply a transition to every current card of a class/period currently in $from. */
    public function bulkTransition(SchoolClass $class, AcademicYear $year, ?AcademicPeriod $period, string $from, string $to, User $user): int
    {
        $cards = ReportCard::where('class_id', $class->id)->where('academic_year_id', $year->id)
            ->where('academic_period_id', $period?->id)->where('is_current', true)->where('status', $from)->get();
        foreach ($cards as $card) {
            $this->transition($card, $to, $user);
        }

        return $cards->count();
    }

    /** Average-based, or credit-based when the school uses teaching units. */
    private function annualDecision(School $school, array $results, array $row): string
    {
        if (isset($row['credits_total']) && $row['credits_total'] > 0) {
            $required = (float) $school->setting('progression_credits_percent');

            return $row['credits_earned'] / $row['credits_total'] * 100 >= $required ? 'promoted' : 'repeated';
        }

        return $row['general'] !== null && $row['general'] >= $results['pass_mark'] ? 'promoted' : 'repeated';
    }

    public function appreciation(?float $average, float $scale): ?string
    {
        if ($average === null) {
            return null;
        }
        $pct = $average / $scale * 100;

        return match (true) {
            $pct >= 80 => 'excellent',
            $pct >= 70 => 'very_good',
            $pct >= 60 => 'good',
            $pct >= 50 => 'fair',
            $pct >= 40 => 'weak',
            default => 'poor',
        };
    }

    private function marksBySubject(SchoolClass $class, AcademicYear $year, ?AcademicPeriod $period): array
    {
        return Assessment::with('grades', 'category')
            ->where('class_id', $class->id)->where('academic_year_id', $year->id)
            ->when($period, fn ($q) => $q->where('academic_period_id', $period->id))
            ->whereIn('status', ['validated', 'published'])
            ->orderBy('held_on')->get()
            ->groupBy('subject_id')->all();
    }

    /** Frozen copy of the marks and the rules used, kept with the card forever. */
    private function snapshot(array $results, array $row, array $marks, int $studentId): array
    {
        $subjects = [];
        foreach ($results['subjects'] as $subjectId => $subject) {
            $subjects[] = [
                'subject_id' => $subjectId,
                'name' => $subject['name'],
                'coefficient' => $subject['coefficient'],
                'workflow' => ['id' => $subject['rules']['workflow_id'], 'version' => $subject['rules']['version'], 'name' => $subject['rules']['name'], 'weights' => $subject['rules']['categories']],
                'average' => $row['subjects'][$subjectId]['average'],
                'marks' => collect($marks[$subjectId] ?? [])->map(function ($a) use ($studentId) {
                    $g = $a->grades->firstWhere('student_id', $studentId);

                    return [
                        'assessment' => $a->title, 'category' => $a->category->code, 'max' => $a->max_mark,
                        'coefficient' => $a->coefficient, 'mark' => $g?->mark, 'status' => $g?->status?->value,
                    ];
                })->values()->all(),
            ];
        }

        return [
            'generated_at' => now()->toIso8601String(),
            'scale' => $results['scale'],
            'pass_mark' => $results['pass_mark'],
            'absence_rule' => $results['absence_rule'],
            'ranking' => $results['ranking'],
            'student' => ['matricule' => $row['student']->matricule, 'name' => $row['student']->full_name, 'annual_matricule' => $row['enrollment']->annual_matricule],
            'subjects' => $subjects,
            'general_average' => $row['general'],
            'points' => $row['points'],
            'coefficients' => $row['coefficients'],
            'rank' => $row['rank'],
            'stats' => $results['stats'],
            'units' => collect($results['units'] ?? [])->map(fn ($u, $id) => [
                'code' => $u['code'], 'name' => $u['name'], 'credits' => $u['credits'],
                'subjects' => array_keys($u['rules']['subjects']),
            ] + ($row['units'][$id] ?? []))->values()->all(),
            'credits_earned' => $row['credits_earned'] ?? null,
            'credits_total' => $row['credits_total'] ?? null,
        ];
    }
}
