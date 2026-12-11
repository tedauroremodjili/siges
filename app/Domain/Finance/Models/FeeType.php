<?php

namespace App\Domain\Finance\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'code', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
