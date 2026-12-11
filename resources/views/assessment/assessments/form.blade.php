@extends('layouts.app')
@section('title', $assessment->exists ? $assessment->title : __('New assessment'))
@section('content')
<form method="POST" action="{{ $assessment->exists ? route('assessments.update', $assessment) : route('assessments.store') }}">
    @csrf @if($assessment->exists) @method('PUT') @endif
    <input type="hidden" name="year_id" value="{{ $year->id }}">
    <x-card :title="__('Details')" icon="edit">
        @if($myAssignments !== null)
            <p class="small muted">{{ __('Your classes and subjects') }}: {{ $myAssignments->map(fn ($a) => $a->schoolClass->name.' / '.$a->subject->name)->join(' · ') ?: __('none') }}</p>
        @endif
        <x-field name="title" :label="__('Title')" :value="$assessment->title" required />
        <div class="form-grid">
            <x-select name="assessment_category_id" :label="__('Category')" :options="$categories->pluck('name', 'id')" :value="$assessment->assessment_category_id" required />
            <x-select name="academic_period_id" :label="__('Period')" :options="$periods->pluck('name', 'id')" :value="$assessment->academic_period_id" required />
            <x-field name="held_on" type="date" :label="__('Date')" :value="$assessment->held_on?->toDateString()" />
            <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" :value="$assessment->class_id" required placeholder="—" />
            <x-select name="subject_id" :label="__('Subject')" :options="$subjects->pluck('name', 'id')" :value="$assessment->subject_id" required placeholder="—" />
            <x-select name="staff_member_id" :label="__('Responsible teacher')" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->full_name])" :value="$assessment->staff_member_id" placeholder="—" />
            <x-field name="max_mark" type="number" step="0.01" :label="__('Maximum mark')" :value="$assessment->max_mark" required :hint="__('e.g. 10, 20, 100')" />
            <x-field name="coefficient" type="number" step="0.01" :label="__('Assessment coefficient')" :value="$assessment->coefficient" required :hint="__('Weight inside its category')" />
        </div>
        <x-field name="description" type="textarea" :label="__('Description')" :value="$assessment->description" />
        <x-form-actions :cancel="$assessment->exists ? route('assessments.show', $assessment) : route('assessments.index')" />
    </x-card>
</form>
@if($assessment->exists)
    <form method="POST" action="{{ route('assessments.destroy', $assessment) }}" class="actions">@csrf @method('DELETE')<button class="btn btn-danger" data-confirm="{{ __('Delete this assessment and its marks?') }}"><x-icon name="trash" size="16" />{{ __('Delete') }}</button></form>
@endif
@endsection
