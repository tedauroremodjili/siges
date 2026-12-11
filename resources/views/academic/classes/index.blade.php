@extends('layouts.app')
@section('title', __('Classes'))
@section('actions')
    <x-year-filter :year="$year" />
    <a class="btn" href="{{ request()->fullUrlWithQuery(['archived' => request()->boolean('archived') ? 0 : 1]) }}"><x-icon name="eye" size="16" />{{ request()->boolean('archived') ? __('Hide archived') : __('Show archived') }}</a>
    <a href="{{ route('classes.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('New class') }}</a>
@endsection
@section('content')
<x-table>
    <x-slot:head><th>{{ __('Class') }}</th><th>{{ __('Level') }}</th><th>{{ __('Main teacher') }}</th><th class="num">{{ __('Students') }}</th><th class="num">{{ __('Capacity') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($classes as $c)
        <tr @if($c->is_archived) class="muted" @endif><td><strong>{{ $c->name }}</strong> {{ $c->code ? '('.$c->code.')' : '' }}</td><td>{{ $c->level?->name }}</td>
            <td>{{ $c->mainTeacher?->full_name }}</td><td class="num">{{ $c->students_count }}</td><td class="num">{{ $c->capacity }}</td>
            <x-row-actions><x-action :href="route('classes.show', $c)" icon="eye" :label="__('View')" /><a class="btn btn-sm" href="{{ route('classes.edit', $c) }}"><x-icon name="edit" size="14" />{{ __('Edit') }}</a>
                <form method="POST" action="{{ route('classes.destroy', $c) }}">@csrf @method('DELETE')<button class="btn btn-sm {{ $c->is_archived ? '' : 'btn-danger' }}" data-confirm="{{ __('Are you sure?') }}"><x-icon :name="$c->is_archived ? 'refresh' : 'archive'" size="14" />{{ $c->is_archived ? __('Restore') : __('Archive') }}</button></form></x-row-actions></tr>
    @empty
        <x-empty :colspan="6" :message="__('No class yet.')" />
    @endforelse
</x-table>
@endsection
