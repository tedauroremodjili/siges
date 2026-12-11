<?php

namespace App\Domain\Shared\Tenancy;

use App\Domain\School\Models\School;
use App\Domain\Shared\Concerns\CastsForeignKeys;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Marks an Eloquent model as owned by a school (tenant).
 */
trait BelongsToSchool
{
    use CastsForeignKeys;

    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function ($model) {
            $tenant = app(TenantContext::class)->id();

            if (empty($model->school_id)) {
                $model->school_id = $tenant;
            } elseif ($tenant !== null && (int) $model->school_id !== $tenant) {
                throw new \LogicException('Cross-school write refused.');
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
