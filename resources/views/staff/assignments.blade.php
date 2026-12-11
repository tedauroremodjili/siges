@extends('layouts.app')
@section('title', __('Teacher assignments'))
@section('subtitle', __('Assignments are specific to each academic year.'))
@section('actions')<x-year-filter :year="$year" />@endsection
@section('content')
<x-card :title="__('Add')" icon="plus">
    <form method="POST" action="{{ route('assignments.store') }}" class="inline">@csrf
        <input type="hidden" name="year_id" value="{{ $year->id }}">
        <x-select name="staff_member_id" :label="__('Teacher')" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->full_name.($t->subjects->isNotEmpty() ? ' ('.$t->subjects->pluck('code')->join(', ').')' : '')])" required placeholder="—" />
        <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" required placeholder="—" />
        <x-select name="subject_id" :label="__('Subject')" :options="$subjects->pluck('name', 'id')" required placeholder="—" />
        <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Assign') }}</button>
    </form>
</x-card>
<x-table :title="__('Teacher assignments')" icon="link" :count="$assignments->count()">
    <x-slot:head><th>{{ __('Class') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Teacher') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($assignments as $a)
        <tr><td>{{ $a->schoolClass->name }}</td><td>{{ $a->subject->name }}</td><td>{{ $a->teacher->full_name }}</td>
            <x-row-actions><form method="POST" action="{{ route('assignments.destroy', $a) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" /></button></form></x-row-actions></tr>
    @empty <x-empty :colspan="4" :message="__('No assignment for this year.')" /> @endforelse
</x-table>
@endsection
