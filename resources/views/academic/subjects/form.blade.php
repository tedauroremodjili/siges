@extends('layouts.app')
@section('title', $subject->exists ? $subject->name : __('New subject'))
@section('actions')<a class="btn btn-ghost" href="{{ route('subjects.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Subjects') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $subject->exists ? route('subjects.update', $subject) : route('subjects.store') }}">
    @csrf @if($subject->exists) @method('PUT') @endif
    <x-card :title="__('Subject')" icon="book" style="max-width:760px">
        <div class="form-grid">
            <x-field name="name" :label="__('Name')" :value="$subject->name" required />
            <x-field name="code" :label="__('Code')" :value="$subject->code" required />
            <x-field name="coefficient" type="number" step="0.01" :label="__('Default coefficient')" :value="$subject->coefficient" required />
            <x-field name="weekly_hours" type="number" :label="__('Weekly hours')" :value="$subject->weekly_hours" />
            <x-select name="educational_level_id" :label="__('Level')" :placeholder="__('All')" :options="$levels->pluck('name', 'id')" :value="$subject->educational_level_id" />
        </div>
        <x-field name="description" type="textarea" :label="__('Description')" :value="$subject->description" />
        <input type="hidden" name="is_active" value="0">
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $subject->is_active))> {{ __('Active') }}</label>
        <x-form-actions :cancel="route('subjects.index')" />
    </x-card>
</form>
@endsection
