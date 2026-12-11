@extends('layouts.app')
@section('title', __('Rooms'))
@section('content')
<x-card :title="__('Add')" icon="plus">
    <form method="POST" action="{{ route('classrooms.store') }}" class="inline">@csrf
        <x-field name="name" :label="__('Name')" required />
        <x-field name="building" :label="__('Building')" />
        <x-field name="capacity" type="number" :label="__('Capacity')" required />
        <x-field name="exam_capacity" type="number" :label="__('Exam capacity')" :hint="__('Seats during exams (spacing)')" />
        <button class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('Add') }}</button>
    </form>
</x-card>
<x-table :title="__('Rooms')" icon="door" :count="$rooms->count()">
    <x-slot:head><th>{{ __('Room') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($rooms as $r)
        <tr @unless($r->is_active) class="muted" @endunless><td>
            <form method="POST" action="{{ route('classrooms.update', $r) }}" class="inline-form">@csrf @method('PUT')
                <input type="text" name="name" value="{{ $r->name }}" style="width:160px;flex:none">
                <input type="text" name="building" value="{{ $r->building }}" placeholder="{{ __('Building') }}" style="width:140px;flex:none">
                <label class="small">{{ __('Capacity') }} <input type="number" name="capacity" value="{{ $r->capacity }}" style="width:80px;min-width:0"></label>
                <label class="small">{{ __('Exam capacity') }} <input type="number" name="exam_capacity" value="{{ $r->exam_capacity }}" style="width:80px;min-width:0"></label>
                <button class="btn btn-sm"><x-icon name="save" size="14" />{{ __('Save') }}</button>
            </form></td>
            <x-row-actions><form method="POST" action="{{ route('classrooms.destroy', $r) }}">@csrf @method('DELETE')<button class="btn btn-sm {{ $r->is_active ? 'btn-danger' : '' }}"><x-icon :name="$r->is_active ? 'ban' : 'power'" size="14" />{{ $r->is_active ? __('Disable') : __('Enable') }}</button></form></x-row-actions></tr>
    @empty <x-empty :colspan="2" :message="__('No room yet.')" /> @endforelse
</x-table>
@endsection
