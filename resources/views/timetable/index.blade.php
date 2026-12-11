@extends('layouts.app')
@section('title', __('Timetables'))
@section('subtitle', $title ?: __('Choose a class, a teacher or a room'))
@section('actions')
    <x-year-filter :year="$year" />
    @if($target)<a class="btn" href="{{ route('timetable.pdf', request()->query()) }}"><x-icon name="download" size="16" />PDF</a><button class="btn" onclick="window.print()"><x-icon name="print" size="16" />{{ __('Print') }}</button>@endif
@endsection
@section('content')
<div class="tabs">
    @foreach(['class' => __('By class'), 'teacher' => __('By teacher'), 'room' => __('By room')] as $k => $label)
        <a href="{{ route('timetable.index', ['view' => $k, 'year_id' => $year->id]) }}" class="{{ $view === $k ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>
<x-filters :keep="['view' => $view, 'year_id' => $year->id]">
    @php($opts = match($view) { 'teacher' => $teachers->mapWithKeys(fn ($t) => [$t->id => $t->full_name]), 'room' => $rooms->pluck('name', 'id'), default => $classes->pluck('name', 'id') })
    <x-select name="id" :options="$opts" :value="request('id')" placeholder="—" onchange="this.form.submit()" />
</x-filters>

@if($target)
<x-card flush>
<div class="table-wrap"><table class="tt">
    <thead><tr><th style="width:90px">{{ __('Time') }}</th>@foreach($days as $d)<th>{{ day_name($d) }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($slots as $slot)
        <tr><td class="small nowrap"><strong>{{ $slot }}</strong></td>
            @foreach($days as $d)
                <td>@foreach(($entries[$d] ?? collect())->filter(fn ($e) => substr($e->starts_at,0,5).'-'.substr($e->ends_at,0,5) === $slot) as $e)
                    <div class="slot"><strong>{{ $e->subject->name }}</strong><br>
                        @if($view !== 'class'){{ $e->schoolClass->name }}<br>@endif
                        @if($view !== 'teacher' && $e->teacher){{ $e->teacher->full_name }}<br>@endif
                        @if($view !== 'room' && $e->classroom)<span class="muted">{{ $e->classroom->name }}</span>@endif
                        @can('timetable.manage')<form method="POST" action="{{ route('timetable.destroy', $e) }}" style="display:inline">@csrf @method('DELETE')<button class="btn-link small" data-confirm="{{ __('Remove this slot?') }}">×</button></form>@endcan
                    </div>
                @endforeach</td>
            @endforeach
        </tr>
    @empty
        <x-empty :colspan="count($days) + 1" :message="__('No lesson scheduled yet.')" />
    @endforelse
    </tbody>
</table></div>
</x-card>
@endif

@can('timetable.manage')
<x-card :title="__('Add a lesson')" icon="plus">
    <p class="small muted">{{ __('Conflicts (teacher, room or class already busy, teacher unavailable, room too small) are detected before saving.') }}</p>
    <form method="POST" action="{{ route('timetable.store') }}">@csrf
        <input type="hidden" name="year_id" value="{{ $year->id }}">
        <div class="form-grid">
            <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="$view === 'class' ? $target?->id : null" required placeholder="—" />
            <x-select name="subject_id" :label="__('Subject')" :options="$subjects->pluck('name', 'id')" required placeholder="—" />
            <x-select name="staff_member_id" :label="__('Teacher')" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->full_name])" :value="$view === 'teacher' ? $target?->id : null" :placeholder="__('Assigned teacher')" />
            <x-select name="classroom_id" :label="__('Room')" :options="$rooms->pluck('name', 'id')" :value="$view === 'room' ? $target?->id : null" placeholder="—" />
            <x-select name="day_of_week" :label="__('Day')" :options="collect(range(1, 6))->mapWithKeys(fn ($d) => [$d => day_name($d)])" />
            <x-field name="starts_at" type="time" :label="__('Start')" required />
            <x-field name="ends_at" type="time" :label="__('End')" required />
        </div>
        <x-form-actions :label="__('Add')" />
    </form>
</x-card>
@endcan
@endsection
