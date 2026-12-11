@extends('layouts.app')
@section('title', __('My space'))
@section('subtitle', $children->count() > 1 ? __('Your children at a glance.') : __('Your school year at a glance.'))
@section('content')
@php
    // The pages of the student space: the same entries as in the sidebar.
    $pages = array_values(array_filter([
        $modules['exams'] ? ['portal.exams', 'My exams', 'calendar', 'Rooms and seats of every paper'] : null,
        $modules['timetable'] ? ['portal.timetable', 'Timetable', 'clock', 'Lessons of the week'] : null,
        $modules['report_cards'] ? ['portal.report-cards', 'Report cards', 'award', 'Averages, ranks and PDF'] : null,
        $modules['finance'] ? ['portal.fees', 'Fees', 'wallet', 'Invoices and balance'] : null,
    ]));
@endphp
@forelse($children as $c)
    <x-card :title="$c['student']->full_name" icon="student">
        <x-slot:actions><span class="muted small"><code>{{ $c['student']->matricule }}</code> · {{ $c['enrollment']?->schoolClass?->name ?? __('Not enrolled this year') }}</span></x-slot:actions>
        <div class="stats">
            @if($modules['exams'])
                @php($next = $c['next_exam'])
                <x-stat :label="__('Next exam')" icon="calendar" tone="navy"
                    :value="$next ? \Illuminate\Support\Str::ucfirst($next['session']->held_on->translatedFormat('D j M')).' · '.substr($next['session']->starts_at, 0, 5) : '—'"
                    :hint="$next ? (($next['session']->subjects->pluck('name')->join(', ') ?: $next['session']->name).($next['allocation'] ? ' · '.$next['allocation']->room->classroom->name : '')) : __('No exam planned')" />
            @endif
            @if($modules['report_cards'])
                <x-stat :label="__('Last average')" icon="award" tone="gold"
                    :value="$c['last_card'] ? avg_fmt($c['last_card']->general_average) : '—'"
                    :hint="$c['last_card'] ? ($c['last_card']->period?->name ?? __('Annual')).' · '.__('Rank').' '.$c['last_card']->rank.'/'.$c['last_card']->class_size : __('No published report card yet.')" />
            @endif
            @if($modules['finance'])
                <x-stat :label="__('Balance')" icon="wallet" :tone="$c['balance'] > 0 ? 'red' : 'teal'" :value="money($c['balance'])"
                    :hint="trans_choice(':count invoice|:count invoices', $c['invoices'])" />
            @endif
            @if($modules['timetable'])
                <x-stat :label="__('Lessons today')" icon="clock" tone="teal" :value="$c['lessons_today']->count()"
                    :hint="$c['lessons_today']->isNotEmpty() ? substr($c['lessons_today']->first()->starts_at, 0, 5).' – '.substr($c['lessons_today']->last()->ends_at, 0, 5) : __('No lesson today')" />
            @endif
        </div>
        @if($c['lessons_today']->isNotEmpty())
            <h3 class="profile-sub">{{ __('Today') }}</h3>
            @foreach($c['lessons_today'] as $e)
                <div class="list-item"><strong class="nowrap">{{ substr($e->starts_at, 0, 5) }}–{{ substr($e->ends_at, 0, 5) }}</strong><span>{{ $e->subject->name }}</span><span class="muted" style="margin-left:auto">{{ $e->classroom?->name }}</span></div>
            @endforeach
        @endif
    </x-card>
@empty
    @include('portal._empty')
@endforelse

@if($pages)
<section class="index-sheet">
    <header class="index-head"><h2>{{ __('My pages') }}</h2></header>
    <div class="modules">
        <div class="module">
            <ul>
                @foreach($pages as [$route, $label, $icon, $hint])
                    <li><a href="{{ route($route) }}"><x-icon :name="$icon" /><span><strong>{{ __($label) }}</strong><em>{{ __($hint) }}</em></span><x-icon name="chevron" size="16" class="chev" /></a></li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endif

@if($modules['services'])
<x-card :title="__('Announcements')" icon="megaphone">
    <x-slot:actions><a class="btn btn-sm btn-ghost" href="{{ route('announcements.index') }}">{{ __('See all') }}</a></x-slot:actions>
    @forelse($announcements as $a)<div class="list-item" style="display:block"><strong>{{ $a->localized('title', app()->getLocale()) }}</strong> <span class="muted small">{{ $a->published_at->format('d/m/Y') }}</span><div style="white-space:pre-line">{{ $a->localized('body', app()->getLocale()) }}</div></div>
    @empty <p class="muted">{{ __('No announcement.') }}</p> @endforelse
</x-card>
@endif
@endsection
