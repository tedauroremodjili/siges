<?php

namespace App\Domain\Examination\Models;

use App\Domain\Academic\Models\SchoolClass;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Student\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAllocation extends Model
{
    use BelongsToSchool;

    public const ATTENDANCE = ['present', 'absent', 'late', 'authorized_absence'];

    protected $fillable = ['school_id', 'exam_session_id', 'exam_room_id', 'student_id', 'class_id', 'seat_number', 'attendance_status', 'recorded_by'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(ExamRoom::class, 'exam_room_id');
    }
}
