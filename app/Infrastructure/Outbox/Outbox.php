<?php

namespace App\Infrastructure\Outbox;

use App\Domain\Shared\Models\OutboxMessage;
use App\Domain\Shared\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

/**
 * Transactional outbox: domain events are written in the same DB transaction as
 * the business change, then published after commit (and retried by
 * `php artisan siges:outbox`), so no event is lost or published for a rolled back change.
 */
class Outbox
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function record(string $event, array $payload): void
    {
        OutboxMessage::create([
            'school_id' => $payload['school_id'] ?? $this->tenant->id(),
            'event' => $event,
            'payload' => $payload,
        ]);

        DB::afterCommit(fn () => app(OutboxDispatcher::class)->dispatchPending(20));
    }
}
