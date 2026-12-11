@extends('layouts.app')
@section('title', __('Examinations'))
@section('actions')
    <x-year-filter :year="$year" />
    @can('exams.manage')<a class="btn btn-primary" href="{{ route('exams.create') }}"><x-icon name="plus" size="16" />{{ __('New exam session') }}</a>@endcan
@endsection
@section('content')
<x-table>
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Exam') }}</th><th>{{ __('Time') }}</th><th>{{ __('Classes') }}</th><th class="num">{{ __('Rooms') }}</th><th class="num">{{ __('Seated students') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($exams as $e)
        <tr><td class="nowrap">{{ $e->held_on->format('d/m/Y') }}</td><td><strong>{{ $e->name }}</strong> <span class="muted small">{{ $e->period?->name }}</span></td><td class="nowrap">{{ $e->timeRange() }}</td>
            <td class="small">{{ $e->classes->pluck('name')->join(', ') }}</td><td class="num">{{ $e->rooms_count }}</td><td class="num">{{ $e->allocations_count }}</td><td>{!! status_badge($e->status) !!}</td>
            <x-row-actions><x-action :href="route('exams.show', $e)" icon="eye" :label="__('View')" />
                @can('exams.manage')@unless($e->isLocked())<x-action :href="route('exams.edit', $e)" icon="edit" :label="__('Edit')" />
                <x-action :href="route('exams.destroy', $e)" method="DELETE" icon="trash" danger :label="__('Delete')" :confirm="__('Are you sure?')" />@endunless @endcan</x-row-actions></tr>
    @empty <x-empty :colspan="8" :message="__('No exam session.')" /> @endforelse
</x-table>
@endsection
