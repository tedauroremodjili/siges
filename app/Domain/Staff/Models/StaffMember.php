<?php

namespace App\Domain\Staff\Models;

use App\Domain\Academic\Models\Subject;
use App\Domain\Document\Models\Document;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Lifecycle: active ⇄ on_leave; active | on_leave → left → active (re-hired). */
class StaffMember extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const LIFECYCLE = [
        'active' => ['on_leave' => 'staff.manage', 'left' => 'staff.manage'],
        'on_leave' => ['active' => 'staff.manage', 'left' => 'staff.manage'],
        'left' => ['active' => 'staff.manage'],
    ];

    public const REASON_REQUIRED = ['left', 'on_leave'];

    protected $attributes = ['status' => 'active'];

    protected $fillable = [
        'school_id', 'user_id', 'staff_number', 'first_name', 'last_name', 'position', 'is_teacher',
        'phone', 'email', 'address', 'hired_on', 'status', 'photo_path',
    ];

    protected $casts = ['hired_on' => 'date', 'is_teacher' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'teacher_subjects');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(TeacherAvailability::class)->orderBy('day_of_week')->orderBy('starts_at');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function scopeTeachers($query)
    {
        return $query->where('is_teacher', true)->where('status', 'active');
    }

    public function getFullNameAttribute(): string
    {
        return $this->first_name.' '.mb_strtoupper($this->last_name);
    }
}
