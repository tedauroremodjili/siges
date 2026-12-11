@extends('layouts.app')
@section('title', __('Levels'))
@section('subtitle', __('e.g. Primary School, Middle School, High School, University'))
@section('content')
<x-card :title="__('Add')" icon="plus">
    <form method="POST" action="{{ route('levels.store') }}" class="inline">@csrf
        <x-field name="name" :label="__('Name')" required />
        <x-field name="position" type="number" :label="__('Order')" />
        <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
    </form>
</x-card>
<x-table :title="__('Levels')" icon="layers" :count="$levels->count()">
    <x-slot:head><th>{{ __('Order') }}</th><th>{{ __('Name') }}</th><th class="num">{{ __('Classes') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @foreach($levels as $l)
        <tr><td colspan="3">
                <form method="POST" action="{{ route('levels.update', $l) }}" class="inline-form">@csrf @method('PUT')
                    <input type="number" name="position" value="{{ $l->position }}" style="width:70px;min-width:0;flex:none">
                    <input type="text" name="name" value="{{ $l->name }}" style="width:260px;flex:none">
                    <span class="muted small">{{ $l->classes_count }} {{ __('classes') }}</span>
                    <button class="btn btn-sm"><x-icon name="save" size="14" />{{ __('Save') }}</button>
                </form></td>
            <x-row-actions><form method="POST" action="{{ route('levels.destroy', $l) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" />{{ __('Delete') }}</button></form></x-row-actions></tr>
    @endforeach
</x-table>
@endsection
