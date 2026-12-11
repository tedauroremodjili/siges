<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    use BelongsToSchool;

    protected $table = 'school_calendar_events';

    protected $fillable = ['school_id', 'academic_year_id', 'title', 'type', 'starts_on', 'ends_on'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public const TYPES = ['school_start', 'holiday', 'public_holiday', 'assessment', 'exam', 'report_publication', 'period_closing', 'other'];
}
