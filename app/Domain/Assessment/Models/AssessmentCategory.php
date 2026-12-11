<?php

namespace App\Domain\Assessment\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AssessmentCategory extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'code', 'default_weight', 'position', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'default_weight' => 'float'];

    /** Display name: the default categories created in English are translated; a school's own names are shown as typed. */
    public function label(): string
    {
        return __($this->name);
    }
}
