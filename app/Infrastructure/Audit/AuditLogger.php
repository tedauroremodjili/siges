<?php

namespace App\Infrastructure\Audit;

use App\Domain\Shared\Models\AuditLog;
use App\Domain\Shared\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;

/** Records sensitive operations (grade validation, publication, payment cancellation...). */
class AuditLogger
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function log(string $action, ?Model $subject = null, array $properties = []): void
    {
        AuditLog::create([
            'school_id' => $subject?->school_id ?? $this->tenant->id(),
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'properties' => $properties ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
