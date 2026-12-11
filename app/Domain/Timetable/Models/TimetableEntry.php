<?php

namespace App\Domain\Timetable\Models;

use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Academic\Models\Subject;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Timetable\ValueObjects\TimeSlot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableEntry extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'academic_year_id', 'class_id', 'subject_id', 'staff_member_id', 'classroom_id', 'day_of_week', 'starts_at', 'ends_at'];

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'staff_member_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function slot(): TimeSlot
    {
        return new TimeSlot((int) $this->day_of_week, substr($this->starts_at, 0, 5), substr($this->ends_at, 0, 5));
    }
}
