<?php

namespace App\Application\Assessment;

use App\Domain\Assessment\Models\AssessmentWorkflow;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Workflows are versioned: saving changes produces a new version and retires the previous one. */
class WorkflowService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  list<array{category_id:int,weight:float}>  $steps
     */
    public function save(?AssessmentWorkflow $previous, array $attributes, array $steps): AssessmentWorkflow
    {
        $steps = array_values(array_filter($steps, fn ($s) => ! empty($s['category_id'])));
        if ($steps === []) {
            throw new BusinessRuleViolation(__('A workflow needs at least one step.'));
        }
        $ids = array_column($steps, 'category_id');
        if (count($ids) !== count(array_unique($ids))) {
            throw new BusinessRuleViolation(__('A category can only appear once in a workflow.'));
        }
        $total = array_sum(array_map(fn ($s) => (float) $s['weight'], $steps));
        if (abs($total - 100) > 0.01) {
            throw new BusinessRuleViolation(__('Step weights must add up to 100% (currently :total%).', ['total' => $total]));
        }

        return DB::transaction(function () use ($previous, $attributes, $steps) {
            if ($previous) {
                $previous->update(['is_active' => false]);
            }
            $workflow = AssessmentWorkflow::create($attributes + [
                'lineage' => $previous?->lineage ?? (string) Str::uuid(),
                'version' => $previous ? AssessmentWorkflow::where('lineage', $previous->lineage)->max('version') + 1 : 1,
                'is_active' => true,
            ]);
            foreach ($steps as $i => $s) {
                $workflow->steps()->create(['assessment_category_id' => $s['category_id'], 'position' => $i + 1, 'weight' => $s['weight']]);
            }
            $this->audit->log('workflow.saved', $workflow, ['version' => $workflow->version]);

            return $workflow;
        });
    }
}
