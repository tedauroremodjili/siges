@extends('layouts.app')
@section('title', __('Attendance statistics'))
@section('actions')
    <x-year-filter :year="$year" />
    <a class="btn btn-ghost" href="{{ route('attendance.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Attendance') }}</a>
@endsection
@section('content')
<form class="filters"><input type="hidden" name="year_id" value="{{ $year->id }}">
    <span class="filters-icon"><x-icon name="filter" size="16" /></span>
    <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="$class?->id" placeholder="—" />
    <x-select name="period_id" :label="__('Period')" :options="$periods->pluck('name', 'id')" :value="$period?->id" :placeholder="__('Whole year')" />
    <div class="filters-buttons"><button class="btn btn-primary btn-sm"><x-icon name="eye" size="15" />{{ __('Show') }}</button></div>
</form>
@if($class)
<x-table :title="$class->name" icon="chart" :count="count($rows)">
    <x-slot:head><th>{{ __('Student') }}</th>@foreach(\App\Domain\Attendance\Models\AttendanceRecord::STATUSES as $st)<th class="num">{{ __('enums.status.'.$st) }}</th>@endforeach<th class="num">{{ __('Attendance rate') }}</th></x-slot:head>
    @foreach($rows as $r)
        @php($total = $r['counts']->sum())
        <tr><td>{{ $r['student']->full_name }}</td>@foreach($r['counts'] as $c)<td class="num">{{ $c }}</td>@endforeach
            <td class="num"><strong>{{ $total ? round(($r['counts']['present'] + $r['counts']['late']) / $total * 100, 1).' %' : '—' }}</strong></td></tr>
    @endforeach
</x-table>
@endif
@endsection
