<?php

namespace App\Domain\School\Models;

use App\Domain\Academic\Models\AcademicYear;
use App\Domain\Identity\Models\User;
use App\Domain\School\Modules\ModuleCatalogue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tenant root aggregate. */
class School extends Model
{
    protected $fillable = [
        'name', 'code', 'type', 'logo_path', 'address', 'phone', 'email', 'country', 'city',
        'founded_year', 'administrative_info', 'default_locale', 'timezone', 'currency',
        'grading_scale', 'settings', 'is_active',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
        'grading_scale' => 'float',
    ];

    public const TYPES = ['primary', 'secondary', 'high_school', 'university', 'mixed'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return ($this->settings ?? [])[$key] ?? config("siges.school_defaults.$key", $default);
    }

    /** @return list<string> modules switched off for this school (dependents included) */
    public function disabledModules(): array
    {
        return ModuleCatalogue::resolveDisabled(($this->settings ?? [])['disabled_modules'] ?? []);
    }

    /** @return list<string> */
    public function enabledModules(): array
    {
        return array_values(array_diff(ModuleCatalogue::keys(), $this->disabledModules()));
    }

    public function moduleEnabled(string $module): bool
    {
        return ! in_array($module, $this->disabledModules(), true);
    }

    /** A permission key outside the catalogue (any other ability) is not module-bound. */
    public function permissionEnabled(string $permission): bool
    {
        $module = ModuleCatalogue::moduleOf($permission);

        return $module === null || $this->moduleEnabled($module);
    }

    /** @param list<string> $enabled modules wished on; core modules and requirements are added. */
    public function setEnabledModules(array $enabled): void
    {
        $enabled = ModuleCatalogue::resolveEnabled($enabled);
        $settings = $this->settings ?? [];
        $settings['disabled_modules'] = array_values(array_diff(ModuleCatalogue::keys(), $enabled));
        $this->settings = $settings;
    }

    public function activeYear(): ?AcademicYear
    {
        return AcademicYear::withoutGlobalScopes()
            ->where('school_id', $this->id)->where('status', 'active')->first();
    }

    public function scale(): float
    {
        return (float) ($this->grading_scale ?: 20);
    }
}
