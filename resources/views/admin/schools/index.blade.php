@extends('layouts.app')
@section('title', __('Schools'))
@section('actions')<a href="{{ route('admin.schools.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('New school') }}</a>@endsection
@section('content')
<x-table>
    <x-slot:head><th>{{ __('Name') }}</th><th>{{ __('Code') }}</th><th>{{ __('Type') }}</th><th>{{ __('City') }}</th><th class="num">{{ __('Users') }}</th><th class="num">{{ __('Students') }}</th><th>{{ __('Last activity') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($schools as $s)
        <tr>
            <td><strong>{{ $s->name }}</strong></td><td><code>{{ $s->code }}</code></td><td>{{ __('enums.school_type.'.$s->type) }}</td><td>{{ $s->city }}</td>
            <td class="num">{{ $s->users_count }}</td><td class="num">{{ $students[$s->id] ?? 0 }}</td>
            <td class="small nowrap">{{ isset($activity[$s->id]) ? \Illuminate\Support\Carbon::parse($activity[$s->id])->diffForHumans() : '—' }}</td>
            <td>{!! status_badge($s->is_active ? 'active' : 'cancelled') !!}</td>
            <x-row-actions>
                <a class="btn btn-sm" href="{{ route('admin.schools.show', $s) }}"><x-icon name="eye" size="14" />{{ __('Supervise') }}</a>
                <a class="btn btn-sm" href="{{ route('admin.schools.edit', $s) }}"><x-icon name="edit" size="14" />{{ __('Edit') }}</a>
                <form method="POST" action="{{ route('admin.schools.toggle', $s) }}">@csrf<button class="btn btn-sm {{ $s->is_active ? 'btn-danger' : '' }}" data-confirm="{{ __('Are you sure?') }}"><x-icon :name="$s->is_active ? 'ban' : 'power'" size="14" />{{ $s->is_active ? __('Deactivate') : __('Activate') }}</button></form>
            </x-row-actions>
        </tr>
    @empty
        <x-empty :colspan="9" :message="__('No school yet.')" />
    @endforelse
</x-table>
@endsection
