@extends('layouts.app')
@section('title', __('Platform dashboard'))
@section('actions')<a href="{{ route('admin.schools.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('New school') }}</a>@endsection
@section('content')
<div class="hero">
    <div>
        <h2>{{ __('Hello, :name', ['name' => auth()->user()->name]) }}</h2>
        <p>{{ __('SIGES platform') }} · {{ now()->translatedFormat('l j F Y') }}</p>
    </div>
</div>
<div class="modules">
    @foreach([
        ['admin.schools.index', 'building', 'Schools', 'Create a school, choose its modules, activate or deactivate it'],
        ['admin.promoters.index', 'briefcase', 'Promoters', 'The person who runs each school: create, disable, reset password'],
        ['admin.users.index', 'users', 'Platform accounts', 'Super administrators and promoters'],
        ['admin.audit', 'eye', 'Platform audit trail', 'Every sensitive operation, in every school'],
        ['admin.deliveries', 'mail', 'E-mails & SMS', 'Messages sent by every school and their status'],
    ] as [$route, $icon, $label, $hint])
        <a class="module" href="{{ route($route) }}" style="display:flex;gap:12px;align-items:center;padding:14px 16px;color:var(--text)">
            <span class="badge-ico" style="width:38px;height:38px;border-radius:10px;display:grid;place-items:center;color:#fff;background:linear-gradient(135deg,var(--blue),var(--teal))"><x-icon :name="$icon" size="18" /></span>
            <span><strong style="display:block;color:var(--navy)">{{ __($label) }}</strong><span class="small muted">{{ __($hint) }}</span></span>
        </a>
    @endforeach
</div>
<div class="stats">
    <x-stat :label="__('Schools')" :value="$stats['schools']" icon="building" tone="navy" :href="route('admin.schools.index')" />
    <x-stat :label="__('Active schools')" :value="$stats['active']" icon="check" tone="teal" :href="route('admin.schools.index')" />
    <x-stat :label="__('Users')" :value="$stats['users']" icon="users" tone="blue" :href="route('admin.users.index')" />
    <x-stat :label="__('Students')" :value="$stats['students']" icon="student" tone="gold" />
</div>
<div class="grid g2">
    <x-table :title="__('Schools')" icon="building" :count="$schools->count()">
        <x-slot:head><th>{{ __('Name') }}</th><th>{{ __('Code') }}</th><th class="num">{{ __('Users') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($schools as $s)
            <tr><td><strong>{{ $s->name }}</strong></td><td><code>{{ $s->code }}</code></td><td class="num">{{ $s->users_count }}</td>
                <td>{!! status_badge($s->is_active ? 'active' : 'cancelled') !!}</td>
                <x-row-actions>
                    <a class="btn btn-sm" href="{{ route('admin.schools.show', $s) }}"><x-icon name="eye" size="14" />{{ __('Supervise') }}</a>
                    <a class="btn btn-sm" href="{{ route('admin.schools.edit', $s) }}"><x-icon name="edit" size="14" />{{ __('Edit') }}</a>
                </x-row-actions></tr>
        @empty <x-empty :colspan="5" :message="__('No school yet.')" /> @endforelse
    </x-table>
    <x-table :title="__('Recent activity')" icon="eye">
        @forelse($activity as $a)
            <tr><td class="small nowrap">{{ $a->created_at->format('d/m H:i') }}</td><td class="small">{{ $a->user?->name }}</td><td class="small"><code>{{ $a->action }}</code></td></tr>
        @empty <x-empty :colspan="3" :message="__('No activity yet.')" /> @endforelse
    </x-table>
</div>
@endsection
