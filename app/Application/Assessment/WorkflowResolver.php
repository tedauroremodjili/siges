<?php

namespace App\Application\Assessment;

use App\Domain\Assessment\Models\AssessmentCategory;
use App\Domain\Assessment\Models\AssessmentWorkflow;

/**
 * Finds the workflow that applies to (year, level, class, subject):
 * the active one with the most specific matching scope wins.
 */
class WorkflowResolver
{
    private ?\Illuminate\Support\Collection $active = null;

    public function resolve(int $yearId, ?int $levelId, int $classId, int $subjectId): ?AssessmentWorkflow
    {
        $this->active ??= AssessmentWorkflow::with('steps.category')->where('is_active', true)->get();

        return $this->active
            ->filter(fn ($w) => (! $w->academic_year_id || $w->academic_year_id == $yearId)
                && (! $w->educational_level_id || $w->educational_level_id == $levelId)
                && (! $w->class_id || $w->class_id == $classId)
                && (! $w->subject_id || $w->subject_id == $subjectId))
            ->sortByDesc(fn ($w) => $w->specificity() * 1000000 + $w->id)
            ->first();
    }

    /**
     * Category weights used for calculation.
     *
     * @return array{workflow_id:?int, version:?int, name:string, weights:array<int,float>}
     */
    public function rules(int $yearId, ?int $levelId, int $classId, int $subjectId): array
    {
        $workflow = $this->resolve($yearId, $levelId, $classId, $subjectId);
        if ($workflow && $workflow->steps->isNotEmpty()) {
            return [
                'workflow_id' => $workflow->id,
                'version' => $workflow->version,
                'name' => $workflow->name,
                'weights' => $workflow->steps->mapWithKeys(fn ($s) => [$s->assessment_category_id => (float) $s->weight])->all(),
            ];
        }

        // Fallback: every active category with its default weight (equal weights if none set).
        $cats = AssessmentCategory::where('is_active', true)->orderBy('position')->get();
        $allZero = $cats->every(fn ($c) => (float) $c->default_weight <= 0);

        return [
            'workflow_id' => null,
            'version' => null,
            'name' => __('Default category weights'),
            'weights' => $cats->mapWithKeys(fn ($c) => [$c->id => $allZero ? 1.0 : (float) $c->default_weight])->all(),
        ];
    }
}
