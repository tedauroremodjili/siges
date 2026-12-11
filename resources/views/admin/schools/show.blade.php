@extends('layouts.app')
@section('title', $school->name)
@section('subtitle', __('Supervision of the school: what it does in SIGES. Read only — the school is run by its promoter.'))
@section('actions')
    <a href="{{ route('admin.audit', ['school_id' => $school->id]) }}" class="btn"><x-icon name="eye" size="16" />{{ __('Audit trail') }}</a>
    <a href="{{ route('admin.schools.edit', $school) }}" class="btn btn-primary"><x-icon name="edit" size="16" />{{ __('Edit') }}</a>
@endsection
@section('content')
@php($fmt = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d/m/Y H:i') : '—')
@php($ago = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->diffForHumans() : __('never'))

<p class="small muted" style="margin:0 0 14px">
    <code>{{ $school->code }}</code> · {{ __('enums.school_type.'.$school->type) }}@if($school->city) · {{ $school->city }}@endif
    · {!! status_badge($school->is_active ? 'active' : 'cancelled') !!}
    · {{ __('Academic year') }} : <strong>{{ $o['year']?->name ?? '—' }}</strong>
    · {{ __('Last activity') }} : <strong>{{ $ago($o['last_activity']) }}</strong>
</p>

@foreach($o['alerts'] as $alert)
    <div class="alert alert-{{ $alert['tone'] === 'danger' ? 'error' : $alert['tone'] }}">{{ $alert['message'] }}</div>
@endforeach

<div class="stats">
    <x-stat :label="__('Students')" :value="$o['stats']['students']" icon="student" tone="navy" :hint="__(':count enrolled this year', ['count' => $o['stats']['enrolled']])" />
    <x-stat :label="__('Staff')" :value="$o['stats']['staff']" icon="briefcase" tone="teal" :hint="__(':count teachers', ['count' => $o['stats']['teachers']])" />
    <x-stat :label="__('Classes')" :value="$o['stats']['classes']" icon="grid" tone="blue" />
    <x-stat :label="__('User accounts')" :value="$o['stats']['users']" icon="users" tone="blue" :hint="__(':count logged in over :days days', ['count' => $o['stats']['users_recent'], 'days' => $window])" />
</div>
<div class="stats">
    <x-stat :label="__('Total billed')" :value="money($o['finance']['billed'], $school->currency)" icon="file" tone="navy" />
    <x-stat :label="__('Total collected')" :value="money($o['finance']['collected'], $school->currency)" icon="wallet" tone="blue" :hint="$o['finance']['rate'].' %'" />
    <x-stat :label="__('Collected over :days days', ['days' => $window])" :value="money($o['finance']['recent'], $school->currency)" icon="wallet" tone="teal" />
    <x-stat :label="__('Families in debt')" :value="$o['finance']['debtors']" icon="bell" :tone="$o['finance']['debtors'] ? 'red' : 'blue'" />
</div>

<x-table :title="__('Use of the modules')" icon="layers" :count="collect($o['modules'])->where('enabled', true)->count().' / '.count($o['modules'])">
    <x-slot:head><th>{{ __('Module') }}</th><th>{{ __('Status') }}</th><th>{{ __('Figures') }}</th><th>{{ __('Last use') }}</th></x-slot:head>
    @foreach($o['modules'] as $m)
        <tr @class(['muted' => ! $m['enabled']])>
            <td><strong>{{ __('enums.perm_group.'.$m['key']) }}</strong></td>
            <td>
                @if(! $m['enabled'])<span class="badge badge-gray">{{ __('Disabled') }}</span>
                @elseif(! $m['used'] && $m['figures'])<span class="badge badge-amber">{{ __('Not used yet') }}</span>
                @else<span class="badge badge-green">{{ __('In use') }}</span>@endif
                @if($m['core'])<span class="badge badge-gray">{{ __('core') }}</span>@endif
            </td>
            <td class="small"><div class="figs">
                @forelse($m['figures'] as $f)
                    <span>{{ __($f['label']) }} : <strong>{{ $f['total'] }}</strong>@if($f['recent']) <span class="muted">(+{{ $f['recent'] }})</span>@endif</span>
                @empty
                    <span class="muted">{{ __('Used by students and parents.') }}</span>
                @endforelse
            </div></td>
            <td class="small nowrap">{{ $m['last'] ? $m['last']->format('d/m/Y') : '—' }}</td>
        </tr>
    @endforeach
    <x-slot:footer><span class="small muted">{{ __('(+n): created over the last :days days.', ['days' => $window]) }}</span></x-slot:footer>
</x-table>

<div class="grid g2">
    <x-card :title="__('Activity over the last 14 days')" icon="chart">
        @php($max = max(1, max($o['timeline'])))
        <div class="tl" role="img" aria-label="{{ __('Recorded operations per day') }}">
            @foreach($o['timeline'] as $day => $n)
                <div class="tl-day" title="{{ \Illuminate\Support\Carbon::parse($day)->format('d/m') }} : {{ $n }}">
                    <span class="tl-n">{{ $n ?: '' }}</span>
                    <span class="tl-bar" style="height:{{ max(2, round($n * 100 / $max)) }}%"></span>
                    <span class="tl-d">{{ \Illuminate\Support\Carbon::parse($day)->format('d') }}</span>
                </div>
            @endforeach
        </div>
        <p class="small muted" style="margin:10px 0 0">{{ __('Recorded operations per day (logins, validations, plans, settings…).') }}</p>
    </x-card>

    <x-card :title="__('Accounts by role')" icon="users">
        @forelse($o['roles'] as $name => $n)
            <div style="display:flex;justify-content:space-between;padding:4px 0;border-bottom:1px solid var(--line)"><span>{{ $name }}</span><strong>{{ $n }}</strong></div>
        @empty
            <p class="muted">{{ __('No user found.') }}</p>
        @endforelse
        <p class="small muted" style="margin:10px 0 0">{{ __('Messages') }} :
            @forelse($o['deliveries'] as $status => $n){{ __('enums.status.'.$status) }} {{ $n }}@if(! $loop->last) · @endif @empty — @endforelse
            · <a href="{{ route('admin.deliveries', ['school_id' => $school->id]) }}">{{ __('Details') }}</a></p>
    </x-card>
</div>

<div class="grid g2">
    <x-table :title="__('Promoters')" icon="briefcase" :count="$o['promoters']->count()">
        <x-slot:head><th>{{ __('Name') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th></x-slot:head>
        @forelse($o['promoters'] as $p)
            <tr><td><strong>{{ $p->name }}</strong><br><span class="small muted">{{ $p->email }}</span></td>
                <td class="small">{{ $ago($p->last_login_at) }}</td>
                <td>{!! status_badge($p->is_active ? 'active' : 'cancelled') !!}</td></tr>
        @empty
            <x-empty :colspan="3" :message="__('The school has no promoter.')" icon="users" />
        @endforelse
        <x-slot:footer><a href="{{ route('admin.promoters.index', ['school_id' => $school->id]) }}" class="small">{{ __('Manage the promoters') }}</a></x-slot:footer>
    </x-table>

    <x-table :title="__('Latest logins')" icon="users">
        <x-slot:head><th>{{ __('Name') }}</th><th>{{ __('Role') }}</th><th>{{ __('Last login') }}</th></x-slot:head>
        @forelse($o['people'] as $u)
            <tr><td>{{ $u->name }}</td><td class="small">{{ $u->roleNames() }}</td><td class="small nowrap">{{ $ago($u->last_login_at) }}</td></tr>
        @empty
            <x-empty :colspan="3" :message="__('No user found.')" icon="users" />
        @endforelse
    </x-table>
</div>

<x-table :title="__('Recent operations')" icon="eye">
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Operation') }}</th><th>{{ __('Concerns') }}</th></x-slot:head>
    @forelse($o['recent'] as $l)
        <tr><td class="nowrap small">{{ $fmt($l->created_at) }}</td>
            <td>{{ $l->user?->name ?? '—' }}</td>
            <td>{{ \App\Application\Platform\SchoolSupervision::actionLabel($l->action) }}<br><code class="small muted">{{ $l->action }}</code></td>
            <td class="small">{{ \App\Application\Platform\SchoolSupervision::subjectLabel($l->subject_type) }}@if($l->subject_id) #{{ $l->subject_id }}@endif</td></tr>
    @empty
        <x-empty :colspan="4" :message="__('No activity yet.')" icon="eye" />
    @endforelse
    <x-slot:footer><a href="{{ route('admin.audit', ['school_id' => $school->id]) }}" class="small">{{ __('Full audit trail of the school') }}</a></x-slot:footer>
</x-table>
@endsection
