@extends('layouts.app')
@section('title', __('Evaluation categories'))
@section('subtitle', __('e.g. Homework, Test, Assessment, Examination — each school defines its own.'))
@section('content')
<x-card :title="__('Add')" icon="plus">
    <form method="POST" action="{{ route('assessment-categories.store') }}" class="inline">@csrf
        <x-field name="name" :label="__('Name')" required />
        <x-field name="code" :label="__('Code')" required />
        <x-field name="default_weight" type="number" step="0.01" :label="__('Default weight (%)')" value="0" required />
        <input type="hidden" name="is_active" value="1">
        <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
    </form>
</x-card>
<x-table :title="__('Evaluation categories')" icon="tag" :count="$categories->count()">
    <x-slot:head><th>{{ __('Category') }}</th></x-slot:head>
    @foreach($categories as $c)
        <tr @unless($c->is_active) class="muted" @endunless><td>
            <form method="POST" action="{{ route('assessment-categories.update', $c) }}" class="inline">@csrf @method('PUT')
                <input type="number" name="position" value="{{ $c->position }}" style="width:60px" title="{{ __('Order') }}">
                <input type="text" name="name" value="{{ $c->name }}" style="width:200px">
                <input type="text" name="code" value="{{ $c->code }}" style="width:90px">
                <label class="small">{{ __('Default weight (%)') }} <input type="number" step="0.01" name="default_weight" value="{{ $c->default_weight }}" style="width:80px"></label>
                <input type="hidden" name="is_active" value="0">
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked($c->is_active)> {{ __('Active') }}</label>
                <button class="btn btn-sm"><x-icon name="save" size="15" />{{ __('Save') }}</button>
            </form></td></tr>
    @endforeach
    <x-slot:footer><span class="small muted">{{ __('Default weights are used only when no workflow applies. Workflows define the steps and weights used to compute averages.') }}</span></x-slot:footer>
</x-table>
@endsection
