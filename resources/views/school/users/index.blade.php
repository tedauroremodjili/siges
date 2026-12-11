@extends('layouts.app')
@section('title', __('Users'))
@section('actions')<a href="{{ route('users.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('New user') }}</a>@endsection
@section('content')
<x-filters>
    <x-field name="q" :value="request('q')" :placeholder="__('Search')" />
</x-filters>
<x-table>
    <x-slot:head><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Roles') }}</th><th>{{ __('Language') }}</th><th>{{ __('Last login') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @forelse($users as $u)
        <tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->roles->pluck('name')->join(', ') }}</td><td>{{ strtoupper($u->locale) }}</td>
            <td class="small">{{ $u->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
            <td>{!! status_badge($u->is_active ? 'active' : 'cancelled') !!}</td>
            <x-row-actions><a class="btn btn-sm" href="{{ route('users.edit', $u) }}"><x-icon name="edit" size="14" />{{ __('Edit') }}</a></x-row-actions></tr>
    @empty <x-empty :colspan="7" icon="users" /> @endforelse
    <x-slot:footer>{{ $users->links() }}</x-slot:footer>
</x-table>
@endsection
