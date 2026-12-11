<?php

namespace App\Domain\Shared\Lifecycle;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** One step in the life of an entity: from → to, by whom, when and why. */
class StatusHistory extends Model
{
    use BelongsToSchool;

    public const UPDATED_AT = null;

    protected $fillable = ['school_id', 'subject_type', 'subject_id', 'from_status', 'to_status', 'reason', 'user_id'];

    protected $casts = ['created_at' => 'datetime', 'subject_id' => 'integer'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
