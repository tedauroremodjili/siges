@extends('layouts.app')
@section('title', $class->exists ? $class->name : __('New class'))
@section('actions')<a class="btn btn-ghost" href="{{ $class->exists ? route('classes.show', $class) : route('classes.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Classes') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $class->exists ? route('classes.update', $class) : route('classes.store') }}">
    @csrf @if($class->exists) @method('PUT') @endif
    <x-card :title="__('Class')" icon="grid" style="max-width:760px">
        <div class="form-grid">
            <x-field name="name" :label="__('Name')" :value="$class->name" required />
            <x-field name="code" :label="__('Code')" :value="$class->code" />
            <x-select name="educational_level_id" :label="__('Level')" placeholder="—" :options="$levels->pluck('name', 'id')" :value="$class->educational_level_id" />
            <x-field name="capacity" type="number" :label="__('Maximum capacity')" :value="$class->capacity" required />
            <x-select name="main_teacher_id" :label="__('Main teacher')" placeholder="—" :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->full_name])" :value="$class->main_teacher_id" />
            <x-select name="next_class_id" :label="__('Next class (promotion)')" placeholder="—" :options="$classes->where('id', '!=', $class->id)->pluck('name', 'id')" :value="$class->next_class_id" />
        </div>
        <x-form-actions :cancel="$class->exists ? route('classes.show', $class) : route('classes.index')" />
    </x-card>
</form>
@endsection
