@extends('layouts.app')
@section('title', $user->exists ? $user->name : __('New user'))
@section('actions')<a class="btn btn-ghost" href="{{ route('users.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Users') }}</a>@endsection
@section('content')
<form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="stack">
    @csrf @if($user->exists) @method('PUT') @endif
    <div class="grid g2">
        <x-card :title="__('Account')" icon="user">
            <div class="form-grid">
                <x-field name="name" :label="__('Name')" :value="$user->name" required />
                <x-field name="email" type="email" :label="__('Email')" :value="$user->email" required />
                <x-field name="password" type="password" :label="__('Password')" :required="! $user->exists" :hint="$user->exists ? __('Leave empty to keep the current password.') : __('At least 8 characters.')" />
                <x-select name="locale" :label="__('Language')" :options="config('siges.locales')" :value="$user->locale" />
            </div>
            @if($user->exists && $user->isPromoter())
                <input type="hidden" name="is_active" value="1">
            @else
                <input type="hidden" name="is_active" value="0">
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> {{ __('Active account') }}</label>
            @endif
        </x-card>
        <div>
            <x-card :title="__('Roles')" icon="shield">
                @if($user->exists && $user->isPromoter())
                    <p class="small"><span class="badge badge-blue">{{ __('Promoter') }}</span> {{ __('Runs the school and holds every permission. This role is given by the platform.') }}</p>
                @endif
                @php($current = old('roles', $user->exists ? $user->roles->pluck('id')->all() : []))
                @foreach($roles as $r)
                    <label class="check"><input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked(in_array($r->id, $current))> {{ __($r->name) }}</label>
                @endforeach
            </x-card>
            <x-card :title="__('Linked record')" icon="link">
                <x-select name="staff_member_id" :label="__('Staff member (teachers, staff)')" placeholder="—" :options="$staff->mapWithKeys(fn ($s) => [$s->id => $s->full_name.' ('.$s->staff_number.')'])" :value="$user->staffMember?->id" />
                <x-select name="student_id" :label="__('Student (student portal)')" placeholder="—" :options="$students->mapWithKeys(fn ($s) => [$s->id => $s->full_name.' ('.$s->matricule.')'])" :value="$user->student?->id" />
                <x-select name="guardian_id" :label="__('Guardian (parent portal)')" placeholder="—" :options="$guardians->mapWithKeys(fn ($g) => [$g->id => $g->full_name.' '.$g->phone])" :value="$user->guardian?->id" />
            </x-card>
        </div>
    </div>
    <x-form-actions :cancel="route('users.index')" />
</form>
@endsection
