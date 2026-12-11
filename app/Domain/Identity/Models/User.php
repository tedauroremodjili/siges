<?php

namespace App\Domain\Identity\Models;

use App\Domain\School\Models\School;
use App\Domain\Staff\Models\StaffMember;
use App\Domain\Student\Models\Guardian;
use App\Domain\Student\Models\Student;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Users are not tenant-scoped globally (login must find them); their school_id
 * ties them to one school, except the Super Administrator (school_id null).
 */
class User extends Authenticatable
{
    use \App\Domain\Shared\Concerns\CastsForeignKeys;

    use Notifiable;

    protected $fillable = ['school_id', 'name', 'email', 'password', 'locale', 'is_super_admin', 'is_active', 'phone', 'notification_channels'];

    protected $hidden = ['password', 'remember_token'];

    /** @var array<string,bool>|null */
    private ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'notification_channels' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    public function staffMember(): HasOne
    {
        return $this->hasOne(StaffMember::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin;
    }

    public function hasRole(string $key): bool
    {
        return $this->roles->contains('key', $key);
    }

    /** Runs his own school: holds every school permission of the modules enabled for it. */
    public function isPromoter(): bool
    {
        return ! $this->isSuperAdmin() && $this->hasRole(Role::PROMOTER);
    }

    public function hasPermission(string $key): bool
    {
        if ($this->isPromoter() && ! in_array($key, Role::PORTAL_PERMISSIONS, true)) {
            return $this->moduleAllows($key);
        }
        if ($this->permissionCache === null) {
            $this->permissionCache = [];
            $this->loadMissing('roles.permissions');
            foreach ($this->roles as $role) {
                foreach ($role->permissions as $permission) {
                    $this->permissionCache[$permission->key] = true;
                }
            }
        }

        return isset($this->permissionCache[$key]) && $this->moduleAllows($key);
    }

    /** The permission's module must be enabled for the school being worked on. */
    public function moduleAllows(string $permission): bool
    {
        $school = tenant()->school() ?? ($this->school_id ? $this->school : null);

        return $school === null || $school->permissionEnabled($permission);
    }

    public function flushPermissionCache(): void
    {
        $this->permissionCache = null;
        $this->unsetRelation('roles');
    }

    public function roleNames(): string
    {
        // System role names are translated; names chosen by a school are shown as typed.
        return $this->isSuperAdmin() ? __('Super Administrator') : $this->roles->pluck('name')->map(fn ($n) => __($n))->join(', ');
    }
}
