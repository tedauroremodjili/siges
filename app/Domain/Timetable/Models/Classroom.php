<?php

namespace App\Domain\Timetable\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'building', 'capacity', 'exam_capacity', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function examCapacity(): int
    {
        return (int) ($this->exam_capacity ?: $this->capacity);
    }
}
