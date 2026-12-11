<?php

namespace App\Domain\Academic\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Student\Models\Enrollment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** "Class" is a reserved word in PHP, hence SchoolClass on table `classes`. */
class SchoolClass extends Model
{
    use BelongsToSchool;

    protected $table = 'classes';

    protected $fillable = ['school_id', 'educational_level_id', 'name', 'code', 'capacity', 'main_teacher_id', 'next_class_id', 'is_archived'];

    protected $casts = ['is_archived' => 'boolean'];

    public function level(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class, 'educational_level_id');
    }

    public function mainTeacher(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'main_teacher_id');
    }

    public function nextClass(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_class_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'class_id');
    }

    public function classSubjects(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'class_id');
    }

    public function activeEnrollments(int $yearId)
    {
        return $this->enrollments()->where('academic_year_id', $yearId)->where('status', 'active');
    }

    public function scopeActive($query)
    {
        return $query->where('is_archived', false);
    }
}
