@extends('layouts.app')
@section('title', $role === 'promoter' ? __('Promoters') : __('Platform accounts'))
@section('subtitle', $role === 'promoter' ? __('The promoter runs his own school and holds every permission inside it.') : __('Super administrators and promoters. The other accounts of a school are managed by its promoter.'))
@section('content')
<x-filters>
    @if($role !== 'promoter')
        <x-select name="role" :label="__('Role')" :options="['' => __('All'), 'super' => __('Super Administrator'), 'promoter' => __('Promoter')]" :value="request('role')" />
    @endif
    <x-select name="school_id" :label="__('School')" :options="['' => __('All')] + $schools->pluck('name', 'id')->all()" :value="request('school_id')" />
    <x-field name="q" :label="__('Search')" :value="request('q')" :placeholder="__('Name or e-mail')" />
    <x-select name="status" :label="__('Status')" :options="['' => __('All'), 'active' => __('enums.status.active'), 'inactive' => __('Disabled')]" :value="request('status')" />
</x-filters>

<div class="grid g2 g-main-side">
    <x-table :title="$role === 'promoter' ? __('Promoters') : __('Users')" icon="users" :count="$users->total()">
        <x-slot:head><th>{{ __('Name') }}</th><th>{{ __('School') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
        @forelse($users as $u)
            <tr>
                <td><strong>{{ $u->name }}</strong><br><span class="small muted">{{ $u->email }}</span></td>
                <td>{{ $u->school?->name ?? __('Platform') }}</td>
                <td class="small">{{ $u->roleNames() }}</td>
                <td>{!! status_badge($u->is_active ? 'active' : 'cancelled') !!}</td>
                <x-row-actions>
                    <details class="inline-details">
                        <summary class="btn btn-sm"><x-icon name="key" size="14" />{{ __('Password') }}</summary>
                        <form method="POST" action="{{ route('admin.users.password', $u) }}" class="inline-form" style="margin-top:6px">@csrf
                            <input type="password" name="password" minlength="8" required placeholder="{{ __('New password') }}" autocomplete="new-password">
                            <button class="btn btn-sm btn-primary"><x-icon name="save" size="14" />{{ __('Save') }}</button></form>
                    </details>
                    @unless($u->is(auth()->user()))
                        <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf<button class="btn btn-sm {{ $u->is_active ? 'btn-danger' : '' }}" data-confirm="{{ __('Are you sure?') }}"><x-icon :name="$u->is_active ? 'ban' : 'power'" size="14" />{{ $u->is_active ? __('Disable') : __('Enable') }}</button></form>
                    @endunless
                </x-row-actions>
            </tr>
        @empty
            <x-empty :colspan="5" :message="__('No user found.')" icon="users" />
        @endforelse
        <x-slot:footer>{{ $users->links() }}</x-slot:footer>
    </x-table>

    <x-card :title="$role === 'promoter' ? __('New promoter') : __('New account')" icon="plus">
        <form method="POST" action="{{ route('admin.users.store') }}">@csrf
            @if($role === 'promoter')
                <input type="hidden" name="kind" value="promoter">
            @else
                <x-select name="kind" :label="__('Account type')" :options="['promoter' => __('Promoter of a school'), 'super' => __('Super Administrator')]" :value="old('kind', 'promoter')" />
            @endif
            <x-select name="school_id" :label="__('School')" :options="['' => '—'] + $schools->pluck('name', 'id')->all()" :value="old('school_id', request('school_id'))" :hint="__('Required for a promoter.')" />
            <x-field name="name" :label="__('Name')" required />
            <x-field name="email" type="email" :label="__('Email')" required />
            <x-field name="password" type="password" :label="__('Password')" required :hint="__('At least 8 characters.')" />
            <x-form-actions />
        </form>
        <p class="small muted" style="margin-top:12px">{{ __('The other accounts of a school (accountant, secretary, teachers…) and their permissions are managed by its promoter, in Administration → Users and Roles & permissions.') }}</p>
    </x-card>
</div>
@endsection
