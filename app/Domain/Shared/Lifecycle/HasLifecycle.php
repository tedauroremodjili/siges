<?php

namespace App\Domain\Shared\Lifecycle;

use App\Domain\Identity\Models\User;
use App\Domain\Shared\Exceptions\BusinessRuleViolation;
use App\Infrastructure\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\DB;

/**
 * Explicit state machine on the `status` column.
 *
 * The model declares:
 *   public const LIFECYCLE = ['from' => ['to' => 'permission.key' | null], ...];
 *       null = system transition only (never offered in the interface)
 *   public const REASON_REQUIRED = ['to', ...];   (optional)
 *
 * and may override the hooks guardTransition() (checks, outside the
 * transaction), beforeTransition() and afterTransition() (side effects,
 * inside the transaction). Every change is written to status_histories and
 * to the audit trail.
 */
trait HasLifecycle
{
    public function statusHistory(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'subject')->latest('id');
    }

    /** @return list<string> */
    public function nextStatuses(): array
    {
        return array_keys(static::LIFECYCLE[$this->status] ?? []);
    }

    public function canTransitionTo(string $to): bool
    {
        return array_key_exists($to, static::LIFECYCLE[$this->status] ?? []);
    }

    public function transitionPermission(string $to): ?string
    {
        return static::LIFECYCLE[$this->status][$to] ?? null;
    }

    /** REASON_REQUIRED lists target states ('left') or single transitions ('validated>allocated'). */
    public function reasonRequiredFor(string $to): bool
    {
        if (! defined(static::class.'::REASON_REQUIRED')) {
            return false;
        }

        return in_array($to, static::REASON_REQUIRED, true) || in_array($this->status.'>'.$to, static::REASON_REQUIRED, true);
    }

    /** Transitions this user may trigger from the interface. @return list<string> */
    public function transitionsFor(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return array_values(array_filter($this->nextStatuses(), function ($to) use ($user) {
            $permission = $this->transitionPermission($to);

            return $permission !== null && ($user->isSuperAdmin() || $user->hasPermission($permission));
        }));
    }

    /** Final states have no way out. */
    public function isFinal(): bool
    {
        return $this->nextStatuses() === [];
    }

    public function transitionTo(string $to, ?string $reason = null, array $attributes = []): static
    {
        $from = $this->status;
        if ($from === $to) {
            return $this;
        }
        if (! $this->canTransitionTo($to)) {
            throw new BusinessRuleViolation(__('Status change from ":from" to ":to" is not allowed.', [
                'from' => self::statusLabel($from), 'to' => self::statusLabel($to),
            ]));
        }
        if ($this->reasonRequiredFor($to) && blank($reason)) {
            throw new BusinessRuleViolation(__('A reason is required for this status change.'));
        }

        $this->guardTransition($from, $to);

        DB::transaction(function () use ($from, $to, $reason, $attributes) {
            $this->beforeTransition($from, $to, $reason);
            $this->forceFill(['status' => $to] + $attributes)->save();
            $this->recordStatusChange($from, $to, $reason);
            $this->afterTransition($from, $to, $reason);
        });

        return $this;
    }

    /** Records a change made by the system (e.g. invoice totals) without a state-machine check. */
    public function recordStatusChange(?string $from, string $to, ?string $reason = null): void
    {
        StatusHistory::create([
            'school_id' => $this->school_id ?? null,
            'subject_type' => $this->getMorphClass(),
            'subject_id' => $this->getKey(),
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'user_id' => auth()->id(),
        ]);
        // Technical lifecycles (deliveries, generated files) keep their history but stay out of the audit trail.
        if (! defined(static::class.'::AUDITED') || static::AUDITED) {
            app(AuditLogger::class)->log($this->getMorphClass().'.'.$to, $this, array_filter(['from' => $from, 'reason' => $reason]));
        }
    }

    public static function statusLabel(?string $status): string
    {
        return $status === null ? '—' : (trans()->has('enums.status.'.$status) ? __('enums.status.'.$status) : $status);
    }

    protected function guardTransition(string $from, string $to): void {}

    protected function beforeTransition(string $from, string $to, ?string $reason): void {}

    protected function afterTransition(string $from, string $to, ?string $reason): void {}
}
