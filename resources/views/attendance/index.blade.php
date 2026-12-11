@extends('layouts.app')
@section('title', __('Attendance'))
@section('actions')
    <x-year-filter :year="$year" />
    <a class="btn" href="{{ route('attendance.report') }}"><x-icon name="chart" size="16" />{{ __('Statistics') }}</a>
    @can('attendance.take')<a class="btn btn-primary" href="{{ route('attendance.create') }}"><x-icon name="check" size="16" />{{ __('Take attendance') }}</a>@endcan
@endsection
@section('content')
<div class="filters"><form class="inline"><x-select name="class_id" :options="$classes->pluck('name', 'id')" :value="request('class_id')" :placeholder="__('All classes')" onchange="this.form.submit()" /></form></div>
<x-table>
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Class') }}</th><th>{{ __('Slot') }}</th><th class="num">{{ __('Students') }}</th><th class="num">{{ __('Absent') }}</th><th class="num">{{ __('Late') }}</th><th>{{ __('Taken by') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($sessions as $s)
        <tr><td class="nowrap">{{ $s->taken_on->format('d/m/Y') }}</td><td>{{ $s->schoolClass->name }}</td><td>{{ $s->slot }}</td><td class="num">{{ $s->records_count }}</td><td class="num">{{ $s->absent_count }}</td><td class="num">{{ $s->late_count }}</td><td class="small">{{ $s->taker?->name }}</td>
            <x-row-actions>@can('attendance.take')<a class="btn btn-sm" href="{{ route('attendance.create', ['class_id' => $s->class_id, 'date' => $s->taken_on->toDateString(), 'slot' => $s->slot]) }}"><x-icon name="edit" size="15" />{{ __('Edit') }}</a>@endcan</x-row-actions></tr>
    @empty <x-empty :colspan="8" :message="__('No roll call yet.')" /> @endforelse
    <x-slot:footer>{{ $sessions->links() }}</x-slot:footer>
</x-table>
@endsection
