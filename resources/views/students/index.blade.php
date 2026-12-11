@extends('layouts.app')
@section('title', __('Students'))
@section('actions')
    @if($year)<x-year-filter :year="$year" />@endif
    <a class="btn" href="{{ route('students.export', request()->query()) }}"><x-icon name="download" size="16" />{{ __('Export Excel') }}</a> <a class="btn" href="{{ route('students.export', request()->query() + ['format' => 'csv']) }}"><x-icon name="download" size="16" />CSV</a>
    @can('students.import')<a class="btn" href="{{ route('students.import') }}"><x-icon name="upload" size="16" />{{ __('Import') }}</a>@endcan
    @can('students.create')<a class="btn btn-primary" href="{{ route('students.create') }}"><x-icon name="plus" size="16" />{{ __('Register a student') }}</a>@endcan
@endsection
@section('content')
<x-filters :keep="$year ? ['year_id' => $year->id] : []">
    <x-field name="q" :value="request('q')" :placeholder="__('Name or matricule')" />
    <x-select name="class_id" :options="$classes->pluck('name', 'id')" :value="request('class_id')" :placeholder="__('All classes')" />
    <x-select name="status" :options="collect(\App\Domain\Student\Models\Student::STATUSES)->mapWithKeys(fn ($s) => [$s => __('enums.status.'.$s)])" :value="request('status')" :placeholder="__('Current students')" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Matricule') }}</th><th>{{ __('Name') }}</th><th>{{ __('Sex') }}</th><th>{{ __('Birth date') }}</th><th>{{ __('Class') }} {{ $year?->name }}</th><th>{{ __('Annual matricule') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($students as $s)
        @php($e = $year ? $s->enrollments->firstWhere('academic_year_id', $year->id) : null)
        <tr><td><code>{{ $s->matricule }}</code></td><td>{{ $s->full_name }}</td><td>{{ $s->gender }}</td>
            <td>{{ $s->birth_date?->format('d/m/Y') }}</td><td>{{ $e?->schoolClass?->name ?? '—' }}</td><td class="small">{{ $e?->annual_matricule }}</td><td>{!! status_badge($s->status) !!}</td>
            <x-row-actions><x-action :href="route('students.show', $s)" icon="eye" :label="__('View')" />
                @can('students.edit')<x-action :href="route('students.edit', $s)" icon="edit" :label="__('Edit')" />@endcan
                @can('students.delete')@if($s->canTransitionTo('archived'))<x-action :href="route('students.destroy', $s)" method="DELETE" icon="trash" danger :label="__('Archive')" :confirm="__('Archive this student record?')" />@endif @endcan</x-row-actions></tr>
    @empty <x-empty :colspan="8" :message="__('No student found.')" /> @endforelse
    <x-slot:footer>{{ $students->links() }}</x-slot:footer>
</x-table>
@endsection
