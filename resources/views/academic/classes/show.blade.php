@extends('layouts.app')
@section('title', __('Class').' '.$class->name)
@section('subtitle', ($class->level?->name ?? '').' · '.__('Main teacher').': '.($class->mainTeacher?->full_name ?? '—'))
@section('actions')
    <x-year-filter :year="$year" />
    @can('academic.manage')<a class="btn" href="{{ route('classes.edit', $class) }}"><x-icon name="edit" size="16" />{{ __('Edit') }}</a>@endcan
    @can('timetable.view')<a class="btn" href="{{ route('timetable.index', ['view' => 'class', 'id' => $class->id]) }}"><x-icon name="clock" size="16" />{{ __('Timetable') }}</a>@endcan
    @can('grades.view')<a class="btn" href="{{ route('results.index', ['class_id' => $class->id]) }}"><x-icon name="chart" size="16" />{{ __('Results') }}</a>@endcan
    @can('students.edit')
        <form method="POST" action="{{ route('classes.access-slips', [$class, 'year_id' => $year->id]) }}">@csrf
            <button class="btn" title="{{ __('Matricule of each student and how to sign in') }}"><x-icon name="print" size="16" />{{ __('Student access slips') }}</button></form>
    @endcan
@endsection
@section('content')
<div class="stats">
    <x-stat :label="__('Students')" :value="$stats['active'].' / '.$class->capacity" icon="student" tone="navy" />
    <x-stat :label="__('Boys')" :value="$stats['boys']" icon="user" tone="blue" />
    <x-stat :label="__('Girls')" :value="$stats['girls']" icon="user" tone="teal" />
    <x-stat :label="__('Subjects')" :value="$subjects->count()" icon="book" tone="gold" />
</div>
<div class="grid g2">
    <x-table :title="__('Students').' ('.$year->name.')'" icon="student" :count="$enrollments->count()">
        <x-slot:head><th>{{ __('Annual matricule') }}</th><th>{{ __('Name') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($enrollments as $e)
            <tr><td class="small">{{ $e->annual_matricule }}</td><td>{{ $e->student->full_name }}</td><td>{!! status_badge($e->status) !!}</td>
                <x-row-actions><x-action :href="route('students.show', $e->student)" icon="eye" :label="__('View')" /></x-row-actions></tr>
        @empty <x-empty :colspan="4" :message="__('No student enrolled.')" /> @endforelse
    </x-table>
    <x-table :title="__('Subjects & coefficients').' ('.$year->name.')'" icon="book" :count="$subjects->count()">
        <x-slot:head><th>{{ __('Subject') }}</th><th>{{ __('Teacher') }}</th><th>{{ __('Coef.') }}</th><th>{{ __('Hours') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @foreach($subjects as $cs)
            <tr>
                <td>{{ $cs->subject->name }}</td><td class="small">{{ $assignments->get($cs->subject_id)?->teacher?->full_name ?? '—' }}</td>
                @can('academic.manage')
                <td colspan="2"><form method="POST" action="{{ route('classes.subjects.update', $cs) }}" class="inline-form">@csrf @method('PUT')
                    <input type="number" step="0.01" name="coefficient" value="{{ $cs->coefficient }}" style="width:70px;min-width:0;flex:none">
                    <input type="number" name="weekly_hours" value="{{ $cs->weekly_hours }}" style="width:60px;min-width:0;flex:none">
                    <button class="btn btn-sm" title="{{ __('Save') }}"><x-icon name="check" size="14" /></button></form></td>
                <x-row-actions><form method="POST" action="{{ route('classes.subjects.destroy', $cs) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" title="{{ __('Delete') }}" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" /></button></form></x-row-actions>
                @else
                <td>{{ $cs->coefficient }}</td><td>{{ $cs->weekly_hours }}</td><td></td>
                @endcan
            </tr>
        @endforeach
        <x-slot:footer>
            <p class="small muted" style="margin:0 0 8px">{{ __('The coefficient of a subject can differ per class and per year.') }}</p>
            @can('academic.manage')
            <form method="POST" action="{{ route('classes.subjects.store', $class) }}" class="inline">@csrf
                <input type="hidden" name="year_id" value="{{ $year->id }}">
                <x-select name="subject_id" :label="__('Add a subject')" :options="$allSubjects->pluck('name', 'id')" required />
                <x-field name="coefficient" type="number" step="0.01" :label="__('Coef.')" style="width:80px" />
                <button class="btn"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
            </form>
            @endcan
        </x-slot:footer>
    </x-table>
</div>
@endsection
