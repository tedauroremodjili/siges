<?php

namespace App\Domain\Attendance\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Student\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    protected $table = 'student_attendance_records';

    protected $fillable = ['school_id', 'attendance_session_id', 'student_id', 'status', 'note'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }
}
