<?php

namespace App\Domain\Examination\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/** A room chosen for the students of one class in an exam session. */
class ExamClassRoom extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'exam_session_id', 'class_id', 'exam_room_id'];
}
