<?php

namespace App\Domain\Document\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A PDF produced in the background.
 * Lifecycle: queued → processing → ready → expired (file deleted after the
 * retention period); processing → queued (automatic retry) | failed;
 * failed → queued (retried by its owner).
 */
class GeneratedDocument extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const AUDITED = false;

    public const MAX_ATTEMPTS = 3;

    public const LIFECYCLE = [
        'queued' => ['processing' => null],
        'processing' => ['ready' => null, 'queued' => null, 'failed' => null],
        'ready' => ['expired' => null],
        'failed' => ['queued' => null],
        'expired' => [],
    ];

    protected $fillable = [
        'school_id', 'user_id', 'type', 'title', 'parameters', 'locale', 'status', 'path', 'file_name', 'size',
        'attempts', 'error', 'started_at', 'completed_at', 'expires_at',
    ];

    protected $casts = [
        'parameters' => 'array', 'size' => 'integer', 'attempts' => 'integer',
        'started_at' => 'datetime', 'completed_at' => 'datetime', 'expires_at' => 'datetime',
    ];

    protected $attributes = ['status' => 'queued', 'attempts' => 0];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }
}
