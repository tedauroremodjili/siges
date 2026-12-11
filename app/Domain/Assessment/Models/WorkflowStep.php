<?php

namespace App\Domain\Assessment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkflowStep extends Model
{
    use \App\Domain\Shared\Concerns\CastsForeignKeys;

    protected $table = 'assessment_workflow_steps';

    protected $fillable = ['assessment_workflow_id', 'assessment_category_id', 'position', 'weight'];

    protected $casts = ['weight' => 'float'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(AssessmentCategory::class, 'assessment_category_id');
    }
}
