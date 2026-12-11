<?php

namespace App\Domain\Examination\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Timetable\Models\Classroom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamRoom extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'exam_session_id', 'classroom_id', 'capacity', 'supervisor_id', 'supervision_report'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'supervisor_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(ExamAllocation::class)->orderBy('seat_number');
    }
}
