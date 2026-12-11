<?php

namespace App\Domain\Identity\Models;

use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use BelongsToSchool;

    /** The promoter runs the whole school: only the super administrator gives this role, and it cannot be edited. */
    public const PROMOTER = 'promoter';

    /** Permissions of the student/parent space, never part of running the school. */
    public const PORTAL_PERMISSIONS = ['portal.view', 'exams.view_own'];

    protected $fillable = ['school_id', 'key', 'name', 'is_system'];

    protected $casts = ['is_system' => 'boolean'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles');
    }

    public function isPromoter(): bool
    {
        return $this->key === self::PROMOTER;
    }
}
