<?php

namespace App\Domain\Staff\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class TeacherAvailability extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'staff_member_id', 'day_of_week', 'starts_at', 'ends_at'];
}
