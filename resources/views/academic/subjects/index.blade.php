@extends('layouts.app')
@section('title', __('Subjects'))
@section('actions')<a href="{{ route('subjects.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('New subject') }}</a>@endsection
@section('content')
<x-table>
    <x-slot:head><th>{{ __('Code') }}</th><th>{{ __('Subject') }}</th><th>{{ __('Level') }}</th><th class="num">{{ __('Default coef.') }}</th><th class="num">{{ __('Weekly hours') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($subjects as $s)
        <tr><td><code>{{ $s->code }}</code></td><td>{{ $s->name }}</td><td>{{ $s->level?->name ?? __('All') }}</td><td class="num">{{ $s->coefficient }}</td><td class="num">{{ $s->weekly_hours }}</td>
            <td>{!! status_badge($s->is_active ? 'active' : 'archived') !!}</td><x-row-actions><a class="btn btn-sm" href="{{ route('subjects.edit', $s) }}"><x-icon name="edit" size="14" />{{ __('Edit') }}</a></x-row-actions></tr>
    @empty <x-empty :colspan="7" :message="__('No subject yet.')" /> @endforelse
</x-table>
@endsection
