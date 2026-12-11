@extends('layouts.app')
@section('title', __('Assessments & marks'))
@section('actions')
    <x-year-filter :year="$year" />
    @can('assessments.manage')<a class="btn btn-primary" href="{{ route('assessments.create') }}"><x-icon name="plus" size="16" />{{ __('New assessment') }}</a>@endcan
@endsection
@section('content')
<x-filters :keep="['year_id' => $year->id]">
    <x-select name="class_id" :options="$classes->pluck('name', 'id')" :value="request('class_id')" :placeholder="__('All classes')" />
    <x-select name="period_id" :options="$periods->pluck('name', 'id')" :value="request('period_id')" :placeholder="__('All periods')" />
    <x-select name="status" :options="collect(\App\Domain\Assessment\Enums\AssessmentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => __('enums.status.'.$s->value)])" :value="request('status')" :placeholder="__('All statuses')" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Title') }}</th><th>{{ __('Category') }}</th><th>{{ __('Class') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Period') }}</th><th>{{ __('Teacher') }}</th><th class="num">/{{ __('max') }}</th><th class="num">{{ __('Coef.') }}</th><th class="num">{{ __('Marks') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @php($grading = app(\App\Application\Assessment\GradeEntryService::class))
    @forelse($assessments as $a)
        @php($editable = $a->status->isEditable() && $grading->canEdit(auth()->user(), $a))
        <tr><td class="nowrap">{{ $a->held_on?->format('d/m/Y') }}</td><td><strong>{{ $a->title }}</strong></td><td>{{ $a->category->name }}</td>
            <td>{{ $a->schoolClass->name }}</td><td>{{ $a->subject->name }}</td><td>{{ $a->period->name }}</td><td class="small">{{ $a->teacher?->full_name }}</td>
            <td class="num">{{ $a->max_mark + 0 }}</td><td class="num">{{ $a->coefficient + 0 }}</td><td class="num">{{ $a->grades_count }}</td><td>{!! status_badge($a->status->value) !!}</td>
            <x-row-actions><x-action :href="route('assessments.show', $a)" icon="eye" :label="__('View')" />
                @if($editable)<x-action :href="route('assessments.edit', $a)" icon="edit" :label="__('Edit')" />
                <x-action :href="route('assessments.destroy', $a)" method="DELETE" icon="trash" danger :label="__('Delete')" :confirm="__('Delete this assessment and its marks?')" />@endif</x-row-actions></tr>
    @empty <x-empty :colspan="12" :message="__('No assessment.')" /> @endforelse
    <x-slot:footer>{{ $assessments->links() }}</x-slot:footer>
</x-table>
@endsection
