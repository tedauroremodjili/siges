@extends('layouts.app')
@section('title', __('Dashboard'))
@section('subtitle', $year ? __('Academic year :y', ['y' => $year->name]) : __('No active academic year'))
@section('content')
@php
    $can = fn ($ability) => auth()->user()->can($ability);
@endphp
<div class="hero">
    <div>
        <h2>{{ __('Hello, :name', ['name' => auth()->user()->name]) }}</h2>
        <p>{{ $currentSchool->name }} · {{ \Illuminate\Support\Str::ucfirst(now()->translatedFormat('l j F Y')) }}</p>
    </div>
    <div class="hero-actions">
        @can('students.create')<a class="btn btn-primary" href="{{ route('students.create') }}"><x-icon name="plus" size="16" />{{ __('Register a student') }}</a>@endcan
        @can('attendance.take')<a class="btn" href="{{ route('attendance.create') }}"><x-icon name="check" size="16" />{{ __('Take attendance') }}</a>@endcan
        @can('finance.view')<a class="btn" href="{{ route('invoices.index') }}"><x-icon name="wallet" size="16" />{{ __('Invoices & payments') }}</a>@endcan
    </div>
</div>

@if(! $year)
    <div class="alert alert-info">{{ __('Start by creating and activating an academic year.') }}
        @can('academic.manage') <a href="{{ route('academic-years.index') }}">{{ __('Academic years') }} →</a>@endcan</div>
@endif

{{-- The school in four figures. --}}
@isset($stats)
<div class="stats">
    <x-stat :label="__('Enrolled students')" :value="$stats['students']" icon="student" tone="navy" :href="route('students.index')" />
    <x-stat :label="__('Classes')" :value="$stats['classes']" icon="grid" tone="navy" :href="$can('academic.manage') ? route('classes.index') : null" />
    <x-stat :label="__('Teachers')" :value="$stats['teachers']" icon="briefcase" tone="navy" :href="$can('staff.view') ? route('staff.index') : null" />
    <x-stat :label="__('Scheduled exams')" :value="$stats['exams']" icon="calendar" tone="navy" :href="$can('exams.documents') ? route('exams.index') : null" />
</div>
@endisset

<div class="dash">
    {{-- Main column: what needs doing, money, classes. --}}
    <div class="stack">
        @isset($stats)
        @php
            // Only what is waiting and what the user may open.
            $todo = collect([
                ['n' => $stats['pending_validation'], 'label' => __('Marks awaiting validation'), 'icon' => 'clipboard', 'href' => $can('grades.view') ? route('assessments.index') : null, 'tone' => 'red'],
                ['n' => $stats['assessments_open'], 'label' => __('Assessments in progress'), 'icon' => 'edit', 'href' => $can('grades.view') ? route('assessments.index') : null, 'tone' => 'blue'],
                ['n' => $stats['cards_pending'], 'label' => __('Report cards in validation'), 'icon' => 'award', 'href' => $can('reportcards.view') ? route('report-cards.index') : null, 'tone' => 'blue'],
                ['n' => isset($finance) ? $finance['debtors'] : 0, 'label' => __('Unpaid invoices'), 'icon' => 'wallet', 'href' => $can('finance.view') ? route('invoices.index') : null, 'tone' => 'red'],
            ])->filter(fn ($row) => $row['n'] > 0 && $row['href']);
        @endphp
        <x-card :title="__('To do')" icon="check">
            @foreach($todo as $row)
                <a class="todo" href="{{ $row['href'] }}">
                    <x-icon :name="$row['icon']" /><span>{{ $row['label'] }}</span>
                    <strong class="todo-n todo-{{ $row['tone'] }}">{{ $row['n'] }}</strong>
                    <x-icon name="chevron" size="16" class="chev" />
                </a>
            @endforeach
            @if($todo->isEmpty())
                <p class="muted" style="margin:0">{{ __('Nothing is waiting: everything is up to date.') }}</p>
            @endif
            @if($stats['cards_published'])
                <p class="small muted" style="margin:10px 0 0">{{ trans_choice(':count report card published|:count report cards published', $stats['cards_published']) }}</p>
            @endif
        </x-card>
        @endisset

        @if($teacher)
        <x-card :title="__('My teaching')" icon="briefcase">
            <h3 class="profile-sub">{{ __('Today') }}</h3>
            @forelse($teacher['today'] as $e)
                <div class="list-item"><strong class="nowrap">{{ substr($e->starts_at,0,5) }}–{{ substr($e->ends_at,0,5) }}</strong><span>{{ $e->subject->name }} · {{ $e->schoolClass->name }}</span><span class="muted" style="margin-left:auto">{{ $e->classroom?->name }}</span></div>
            @empty <p class="muted">{{ __('No lesson today.') }}</p> @endforelse
            <h3 class="profile-sub">{{ __('Classes & subjects') }}</h3>
            @foreach($teacher['assignments'] as $a)
                <div class="list-item"><span>{{ $a->schoolClass->name }} — {{ $a->subject->name }}</span><a class="btn btn-sm" style="margin-left:auto" href="{{ route('assessments.create', ['class_id' => $a->class_id, 'subject_id' => $a->subject_id]) }}"><x-icon name="plus" size="14" />{{ __('assessment') }}</a></div>
            @endforeach
            <h3 class="profile-sub">{{ __('Marks to enter') }}</h3>
            @forelse($teacher['drafts'] as $a)
                <div class="list-item"><a href="{{ route('assessments.show', $a) }}">{{ $a->title }}</a> <span class="muted small">{{ $a->schoolClass->name }} · {{ $a->subject->name }}</span></div>
            @empty <p class="muted">{{ __('Nothing pending.') }}</p> @endforelse
        </x-card>
        @endif

        @isset($finance)
        @php
            $rate = $finance['billed'] > 0 ? round($finance['collected'] / $finance['billed'] * 100) : 0;
        @endphp
        <x-card :title="__('School fees')" icon="wallet">
            <x-slot:actions><a class="btn btn-sm btn-ghost" href="{{ route('invoices.index') }}">{{ __('Invoices & payments') }}</a></x-slot:actions>
            <div class="fees-head">
                <div><span class="muted small">{{ __('Total collected') }}</span><strong>{{ money($finance['collected']) }}</strong></div>
                <div class="fees-rate">{{ $rate }} %</div>
            </div>
            <div class="bar fees-bar"><span style="width:{{ min(100, $rate) }}%"></span></div>
            <dl class="fees-figures">
                <div><dt>{{ __('Total billed') }}</dt><dd>{{ money($finance['billed']) }}</dd></div>
                <div><dt>{{ __('Outstanding') }}</dt><dd class="{{ $finance['billed'] - $finance['collected'] > 0 ? 'neg' : '' }}">{{ money($finance['billed'] - $finance['collected']) }}</dd></div>
                <div><dt>{{ __('Collected today') }}</dt><dd>{{ money($finance['today']) }}</dd></div>
            </dl>
        </x-card>
        @endisset

        @isset($byClass)
        <x-card :title="__('Students per class')" icon="grid">
            @forelse($byClass as $c)
                @php
                    $pct = min(100, $c->capacity ? round($c->students_count / $c->capacity * 100) : 0);
                @endphp
                <div class="list-item">
                    <a href="{{ route('classes.show', $c) }}" style="min-width:110px"><strong>{{ $c->name }}</strong></a>
                    <div class="bar {{ $pct >= 100 ? 'full' : ($pct >= 85 ? 'warn' : '') }}" style="flex:1"><span style="width:{{ $pct }}%"></span></div>
                    <span class="small nowrap" style="min-width:64px;text-align:right">{{ $c->students_count }} / {{ $c->capacity }}</span>
                </div>
            @empty <p class="muted">{{ __('No class yet.') }}</p> @endforelse
        </x-card>
        @endisset
    </div>

    {{-- Side column: the agenda. --}}
    <div class="stack">
        @if(! empty($supervisions) && $supervisions->isNotEmpty())
        <x-card :title="__('My exam supervisions')" icon="door">
            @foreach($supervisions as $r)
                <div class="list-item">
                    <span class="date">{{ $r->session->held_on->format('d') }}<small>{{ $r->session->held_on->translatedFormat('M') }}</small></span>
                    <span>@can('exams.supervise')<a href="{{ route('exams.room', $r) }}">@endcan<strong>{{ $r->classroom->name }}</strong>@can('exams.supervise')</a>@endcan — {{ $r->session->name }}<br><span class="muted small">{{ $r->session->timeRange() }} · {{ __(':n student(s)', ['n' => $r->allocations_count]) }}</span></span>
                </div>
            @endforeach
        </x-card>
        @endif

        @isset($upcomingExams)
        <x-card :title="__('Upcoming exams')" icon="calendar">
            <x-slot:actions>@if($can('exams.documents'))<a class="btn btn-sm btn-ghost" href="{{ route('exams.index') }}">{{ __('See all') }}</a>@endif</x-slot:actions>
            @forelse($upcomingExams as $e)
                <div class="list-item">
                    <span class="date">{{ $e->held_on->format('d') }}<small>{{ $e->held_on->translatedFormat('M') }}</small></span>
                    <span style="min-width:0"><a href="{{ route('exams.show', $e) }}"><strong>{{ $e->subjects->first()?->name ?? $e->name }}</strong></a><br><span class="muted small">{{ $e->timeRange() }}</span></span>
                    <span style="margin-left:auto">{!! status_badge($e->status) !!}</span>
                </div>
            @empty <p class="muted">{{ __('No exam scheduled.') }}</p> @endforelse
        </x-card>
        @endisset

        @if($announcements !== null)
        <x-card :title="__('Announcements')" icon="megaphone">
            <x-slot:actions><a class="btn btn-sm btn-ghost" href="{{ route('announcements.index') }}">{{ __('See all') }}</a></x-slot:actions>
            @forelse($announcements as $a)
                <div class="list-item" style="display:block"><strong>{{ $a->localized('title', app()->getLocale()) }}</strong> <span class="muted small">{{ $a->published_at->format('d/m/Y') }}</span>
                    <div class="small">{{ \Illuminate\Support\Str::limit($a->localized('body', app()->getLocale()), 160) }}</div></div>
            @empty <p class="muted">{{ __('No announcement.') }}</p> @endforelse
        </x-card>
        @endif
    </div>
</div>

{{-- Every module, folded away: the sidebar already lists them. --}}
<details class="dash-modules">
    <summary><x-icon name="grid" size="16" />{{ __('All modules') }}</summary>
    @include('dashboard._modules')
</details>
@endsection
