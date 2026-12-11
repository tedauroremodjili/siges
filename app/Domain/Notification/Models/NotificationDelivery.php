<?php

namespace App\Domain\Notification\Models;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Lifecycle\HasLifecycle;
use App\Domain\Shared\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One e-mail or SMS to one recipient.
 * Lifecycle: pending → sending → sent | (pending again for a retry) | failed;
 * a failed delivery can be retried, a pending one cancelled.
 */
class NotificationDelivery extends Model
{
    use BelongsToSchool, HasLifecycle;

    public const CHANNELS = ['mail', 'sms'];

    public const AUDITED = false;

    public const LIFECYCLE = [
        'pending' => ['sending' => null, 'cancelled' => 'settings.manage'],
        'sending' => ['sent' => null, 'pending' => null, 'failed' => null],
        'failed' => ['pending' => 'settings.manage'],
        'sent' => [],
        'cancelled' => [],
    ];

    protected $fillable = [
        'school_id', 'channel', 'event', 'recipient', 'recipient_name', 'user_id', 'subject', 'body',
        'status', 'attempts', 'last_error', 'provider_reference', 'sent_at',
    ];

    protected $casts = ['sent_at' => 'datetime', 'attempts' => 'integer'];

    protected $attributes = ['status' => 'pending', 'attempts' => 0];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Retrying a failed delivery starts a fresh series of attempts. */
    protected function afterTransition(string $from, string $to, ?string $reason): void
    {
        if ($from === 'failed' && $to === 'pending') {
            $this->forceFill(['attempts' => 0, 'last_error' => null])->save();
            \App\Jobs\SendNotificationDelivery::dispatch($this->id)->afterCommit();
        }
    }
}
