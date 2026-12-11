@extends('layouts.app')
@section('title', __('Academic year :y', ['y' => $year->name]))
@section('subtitle', $year->starts_on->format('d/m/Y').' → '.$year->ends_on->format('d/m/Y'))
@section('actions')
    {!! status_badge($year->status) !!}
    <a class="btn btn-ghost" href="{{ route('academic-years.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Academic years') }}</a>
@endsection
@section('content')
@include('partials.lifecycle', ['subject' => $year, 'type' => 'academic_year'])

<div class="grid g2">
    <x-table :title="__('Periods')" icon="calendar" :count="$year->periods->count()">
        <x-slot:head><th>#</th><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Dates') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($year->periods as $p)
            <tr><td>{{ $p->position }}</td><td>{{ $p->name }} {!! status_badge($p->status) !!}</td><td>{{ __('enums.period_type.'.$p->type) }}</td><td class="small">{{ $p->starts_on->format('d/m') }} – {{ $p->ends_on->format('d/m/Y') }}</td>
                <x-row-actions>
                    @foreach($p->transitionsFor(auth()->user()) as $to)
                        <form method="POST" action="{{ route('lifecycle.transition', ['academic_period', $p->id]) }}" class="inline-form">@csrf
                            <input type="hidden" name="to" value="{{ $to }}">
                            @if($p->reasonRequiredFor($to))<input name="reason" required placeholder="{{ __('Reason (required)') }}">@endif
                            <button class="btn btn-sm"><x-icon :name="$to === 'closed' ? 'lock' : 'unlock'" size="14" />{{ $to === 'closed' ? __('Close') : __('Reopen') }}</button></form>
                    @endforeach
                    <form method="POST" action="{{ route('periods.destroy', $p) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" />{{ __('Delete') }}</button></form>
                </x-row-actions></tr>
        @empty
            <x-empty :colspan="5" :message="__('No period yet: add the terms or semesters of the year below (e.g. Term 1, Term 2, Term 3).')" icon="calendar" />
        @endforelse
        <x-slot:footer>
            @unless($year->isClosed())
            <details class="add-form" @if($year->periods->isEmpty() || $errors->hasAny(['name', 'starts_on', 'ends_on']) && old('_form') === 'period') open @endif>
            <summary class="btn btn-sm"><x-icon name="plus" size="14" />{{ __('Add a period') }}</summary>
            <p class="small muted" style="margin:10px 0 8px">{{ __('Terms, semesters or custom periods: the number and type are free.') }}</p>
            <form method="POST" action="{{ route('periods.store', $year) }}">@csrf<input type="hidden" name="_form" value="period">
                <div class="form-grid">
                    <x-field name="name" :label="__('Name')" placeholder="Term 1" required />
                    <x-select name="type" :label="__('Type')" :options="collect(\App\Domain\Academic\Models\AcademicPeriod::TYPES)->mapWithKeys(fn ($t) => [$t => __('enums.period_type.'.$t)])" />
                    <x-field name="starts_on" type="date" :label="__('Start date')" required />
                    <x-field name="ends_on" type="date" :label="__('End date')" required />
                </div>
                <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Add period') }}</button>
            </form>
            </details>
            @endunless
        </x-slot:footer>
    </x-table>
    <x-table :title="__('School calendar')" icon="calendar" :count="$year->events->count()">
        @forelse($year->events as $e)
            <tr><td class="nowrap small">{{ $e->starts_on->format('d/m/Y') }}{{ $e->ends_on ? ' → '.$e->ends_on->format('d/m/Y') : '' }}</td><td>{{ $e->title }}</td><td><span class="badge badge-gray">{{ __('enums.event_type.'.$e->type) }}</span></td>
                <x-row-actions><form method="POST" action="{{ route('events.destroy', $e) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" />{{ __('Delete') }}</button></form></x-row-actions></tr>
        @empty
            <x-empty :colspan="4" :message="__('No event yet: add the start of the school year, the holidays and the exam weeks.')" icon="calendar" />
        @endforelse
        <x-slot:footer>
            <details class="add-form" @if($year->events->isEmpty() || $errors->hasAny(['title', 'starts_on']) && old('_form') === 'event') open @endif>
            <summary class="btn btn-sm"><x-icon name="plus" size="14" />{{ __('Add an event') }}</summary>
            <form method="POST" action="{{ route('events.store', $year) }}" style="margin-top:10px">@csrf<input type="hidden" name="_form" value="event">
                <div class="form-grid">
                    <x-field name="title" :label="__('Title')" required />
                    <x-select name="type" :label="__('Type')" :options="collect(\App\Domain\Academic\Models\CalendarEvent::TYPES)->mapWithKeys(fn ($t) => [$t => __('enums.event_type.'.$t)])" />
                    <x-field name="starts_on" type="date" :label="__('Start date')" required />
                    <x-field name="ends_on" type="date" :label="__('End date')" />
                </div>
                <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Add event') }}</button>
            </form>
            </details>
        </x-slot:footer>
    </x-table>
</div>
@endsection
