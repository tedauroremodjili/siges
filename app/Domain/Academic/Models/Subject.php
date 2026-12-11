<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subject extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'educational_level_id', 'name', 'code', 'description', 'coefficient', 'weekly_hours', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'coefficient' => 'float'];

    public function level(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'educational_level_id');
    }
}
