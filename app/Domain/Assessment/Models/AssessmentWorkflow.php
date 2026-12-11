<?php

namespace App\Domain\Assessment\Models;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Academic\Models\EducationalLevel;
use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ordered evaluation steps (categories + weights) leading to final results.
 * Scope: school (all null) < year < level < class < subject; most specific wins.
 * Versioned: a change creates a new version, older versions stay for history.
 */
class AssessmentWorkflow extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'academic_year_id', 'educational_level_id', 'class_id', 'subject_id', 'lineage', 'version', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('position');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'educational_level_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function specificity(): int
    {
        return ($this->subject_id ? 8 : 0) + ($this->class_id ? 4 : 0) + ($this->educational_level_id ? 2 : 0) + ($this->academic_year_id ? 1 : 0);
    }

    public function scopeLabel(): string
    {
        $parts = array_filter([
            $this->academicYear?->name, $this->level?->name, $this->schoolClass?->name, $this->subject?->name,
        ]);

        return $parts ? implode(' / ', $parts) : __('Whole school');
    }

    public function chain(): string
    {
        return $this->steps->map(fn ($s) => $s->category->label().' '.self::percent($s->weight))->join(' + ').' = '.__('average');
    }

    /** "20 %" without useless decimals. */
    public static function percent(float $weight): string
    {
        return rtrim(rtrim(number_format($weight, 2, ',', ''), '0'), ',').' %';
    }

    /**
     * Who the rule is for, in words: "the whole school", "class Grade 8, Mathematics"…
     */
    public function audience(): string
    {
        $parts = array_filter([
            $this->subject ? __('subject :name', ['name' => $this->subject->name]) : null,
            $this->schoolClass ? __('class :name', ['name' => $this->schoolClass->name]) : null,
            $this->level ? __('level :name', ['name' => $this->level->name]) : null,
            $this->academicYear ? __('year :name', ['name' => $this->academicYear->name]) : null,
        ]);

        return $parts ? implode(' · ', $parts) : __('The whole school (every class, every subject)');
    }
}
