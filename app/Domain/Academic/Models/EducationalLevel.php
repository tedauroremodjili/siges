<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationalLevel extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'position'];

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }
}
