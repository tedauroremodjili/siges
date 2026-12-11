@extends('layouts.app')
@section('title', __('Roles & permissions'))
@section('actions')<a href="{{ route('roles.create') }}" class="btn btn-primary"><x-icon name="plus" size="16" />{{ __('New role') }}</a>@endsection
@section('content')
<x-card :title="__('Modules enabled for this school')" icon="layers">
    @foreach($enabledModules as $m)<span class="badge badge-green">{{ __('enums.perm_group.'.$m) }}</span> @endforeach
    @if($disabledModules)
        <p class="small"><span class="muted">{{ __('Disabled') }}:</span>
            @foreach($disabledModules as $m)<span class="badge badge-gray">{{ __('enums.perm_group.'.$m) }}</span> @endforeach</p>
    @endif
</x-card>
<x-table :title="__('Roles')" icon="shield" :count="$roles->count()">
    <x-slot:head><th>{{ __('Role') }}</th><th class="num">{{ __('Permissions') }}</th><th class="num">{{ __('Users') }}</th><th class="actions-col">{{ __('Actions') }}</th></x-slot:head>
    @foreach($roles as $r)
        <tr><td>{{ __($r->name) }} @if($r->is_system)<span class="badge badge-gray">{{ __('system') }}</span>@endif</td>
            @if($r->isPromoter())
            <td class="num"><span class="badge badge-blue">{{ __('All permissions') }}</span></td>
            <td class="num">{{ $r->users_count }}</td>
            <td class="small muted">{{ __('Given by the platform') }}</td></tr>
            @continue
            @endif
            <td class="num">{{ $r->active_permissions_count }}@if($r->active_permissions_count !== $r->permissions->count()) <span class="muted small" title="{{ __('Permissions held in disabled modules') }}">(+{{ $r->permissions->count() - $r->active_permissions_count }})</span>@endif</td>
            <td class="num">{{ $r->users_count }}</td>
            <x-row-actions><a class="btn btn-sm" href="{{ route('roles.edit', $r) }}"><x-icon name="edit" size="14" />{{ __('Edit') }}</a>
                @unless($r->is_system)<form method="POST" action="{{ route('roles.destroy', $r) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" data-confirm="{{ __('Are you sure?') }}"><x-icon name="trash" size="14" />{{ __('Delete') }}</button></form>@endunless</x-row-actions></tr>
    @endforeach
</x-table>
@endsection
