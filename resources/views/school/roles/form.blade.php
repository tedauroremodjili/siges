@extends('layouts.app')
@section('title', $role->exists ? $role->name : __('New role'))
@section('actions')<a class="btn btn-ghost" href="{{ route('roles.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Roles & permissions') }}</a>@endsection
@section('content')
@php($checked = array_map('intval', old('permissions', $selected)))
<form method="POST" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}" id="role-form" class="stack">
    @csrf @if($role->exists) @method('PUT') @endif
    <x-card :title="__('Role')" icon="shield">
        <div class="form-grid"><x-field name="name" :label="__('Role name')" :value="$role->name" required /></div>
    </x-card>

    <p class="muted small">{{ __('Permissions are grouped by module. Tick a module to grant all of its permissions at once, or choose them one by one.') }}</p>

    <div class="grid g3">
        @foreach($modules as $module => $m)
            @if($m['enabled'])
                <x-card class="module" data-module="{{ $module }}">
                    <label class="check module-head">
                        <input type="checkbox" class="module-toggle" aria-label="{{ __('All permissions of the module') }}">
                        <h3 style="margin:0">{{ __('enums.perm_group.'.$module) }}</h3>
                        <span class="badge badge-gray module-count"></span>
                    </label>
                    <hr style="border:0;border-top:1px solid #e5e7eb;margin:8px 0">
                    @foreach($m['permissions'] as $p)
                        <label class="check"><input type="checkbox" class="perm" name="permissions[]" value="{{ $p->id }}" @checked(in_array($p->id, $checked, true))> {{ __('enums.perm.'.$p->key) }} <span class="muted small">{{ $p->key }}</span></label>
                    @endforeach
                </x-card>
            @endif
        @endforeach
    </div>

    @php($off = $modules->reject(fn ($m) => $m['enabled']))
    @if($off->isNotEmpty())
        <x-card :title="__('Modules not enabled for this school')" icon="layers" style="opacity:.75">
            <p class="muted small">{{ __('These permissions cannot be used while the module is disabled. What this role holds in them is kept and applies again when the module is enabled.') }}</p>
            <ul style="margin:0">
                @foreach($off as $module => $m)
                    @php($held = $m['permissions']->filter(fn ($p) => in_array($p->id, $checked, true))->count())
                    <li>{{ __('enums.perm_group.'.$module) }} <span class="muted small">({{ $held }}/{{ $m['permissions']->count() }})</span></li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-form-actions :cancel="route('roles.index')" />
</form>
@endsection
@push('scripts')
<script>
    // Module checkbox: ticks / unticks every permission of the module; shows a partial state otherwise.
    document.querySelectorAll('#role-form .module').forEach(function (card) {
        const toggle = card.querySelector('.module-toggle');
        const perms = [...card.querySelectorAll('.perm')];
        const count = card.querySelector('.module-count');
        function refresh() {
            const n = perms.filter((p) => p.checked).length;
            toggle.checked = n === perms.length;
            toggle.indeterminate = n > 0 && n < perms.length;
            count.textContent = n + '/' + perms.length;
        }
        toggle.addEventListener('change', () => { perms.forEach((p) => { p.checked = toggle.checked; }); refresh(); });
        perms.forEach((p) => p.addEventListener('change', refresh));
        refresh();
    });
</script>
@endpush
