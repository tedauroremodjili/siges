<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSession extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'class_id', 'taken_on', 'slot', 'taken_by'];

    protected $casts = ['taken_on' => 'date'];

    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function taker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }
}
