<?php

use App\Domain\Shared\Tenancy\TenantContext;
use Illuminate\Validation\Rule;

if (! function_exists('tenant')) {
    function tenant(): TenantContext
    {
        return app(TenantContext::class);
    }
}

if (! function_exists('tenant_exists')) {
    /** exists rule restricted to the current school (prevents referencing another school's rows). */
    function tenant_exists(string $table, string $column = 'id')
    {
        return Rule::exists($table, $column)->where('school_id', tenant()->id());
    }
}

if (! function_exists('tenant_unique')) {
    function tenant_unique(string $table, string $column, $ignore = null)
    {
        $rule = Rule::unique($table, $column)->where('school_id', tenant()->id());

        return $ignore ? $rule->ignore($ignore) : $rule;
    }
}

if (! function_exists('money')) {
    function money($amount, ?string $currency = null): string
    {
        $currency ??= tenant()->school()?->currency ?? '';

        return number_format((float) $amount, 2, ',', ' ').' '.$currency;
    }
}

if (! function_exists('avg_fmt')) {
    function avg_fmt($value, int $decimals = 2): string
    {
        return $value === null ? '—' : number_format((float) $value, $decimals, ',', '');
    }
}

if (! function_exists('day_name')) {
    function day_name(int $day): string
    {
        return __('enums.days.'.$day);
    }
}

if (! function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        $map = [
            // Gold "seal" = an official, final act (published, paid, validated, approved).
            'active' => 'green', 'published' => 'seal', 'paid' => 'seal', 'validated' => 'seal', 'approved' => 'seal',
            'present' => 'green', 'valid' => 'green', 'allocated' => 'blue', 'completed' => 'gray', 'closed' => 'gray',
            'submitted' => 'amber', 'partial' => 'amber', 'late' => 'amber', 'planned' => 'gray', 'draft' => 'gray',
            'unpaid' => 'red', 'absent' => 'red', 'cancelled' => 'red', 'archived' => 'gray', 'excused' => 'blue',
            'authorized_absence' => 'blue', 'transferred' => 'amber', 'left' => 'gray', 'graduated' => 'blue',
            'suspended' => 'amber', 'on_leave' => 'amber', 'open' => 'green', 'queued' => 'gray', 'processing' => 'blue',
            'ready' => 'green', 'failed' => 'red', 'expired' => 'gray', 'pending' => 'amber', 'sending' => 'blue', 'sent' => 'green',
        ];
        $color = $map[$status] ?? 'gray';

        $label = trans()->has('enums.status.'.$status) ? __('enums.status.'.$status) : (string) $status;

        return '<span class="badge badge-'.$color.'">'.e($label).'</span>';
    }
}

if (! function_exists('photo_src')) {
    /** Inline image of a stored ID photo (private disk), or null. */
    function photo_src(?string $path): ?string
    {
        return \App\Infrastructure\Storage\PhotoStore::src($path);
    }
}
