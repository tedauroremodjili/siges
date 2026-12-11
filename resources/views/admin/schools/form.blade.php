@extends('layouts.app')
@section('title', $school->exists ? $school->name : __('New school'))
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.schools.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Schools') }}</a>@endsection
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $school->exists ? route('admin.schools.update', $school) : route('admin.schools.store') }}">
    @csrf @if($school->exists) @method('PUT') @endif
    <div class="grid g2">
        <x-card :title="__('School information')" icon="building">
            @include('school._identity', ['school' => $school, 'withCode' => true])
        </x-card>
        <div>
            @unless($school->exists)
            <x-card :title="__('Promoter')" icon="shield">
                <x-field name="admin_name" :label="__('Name')" required />
                <x-field name="admin_email" type="email" :label="__('Email')" required />
                <x-field name="admin_password" type="password" :label="__('Password')" required :hint="__('At least 8 characters.')" />
            </x-card>
            @endunless
            @include('admin.schools._modules', ['school' => $school])
        </div>
    </div>
    <x-form-actions :cancel="route('admin.schools.index')" />
</form>
@if($school->exists)
<x-card :title="__('Promoters')" icon="shield" style="margin-top:18px">
    @foreach($admins as $a)<div class="list-item"><x-icon name="user" size="16" /><span>{{ $a->name }} — {{ $a->email }}</span></div>@endforeach
    <form method="POST" action="{{ route('admin.schools.admins', $school) }}" class="inline" style="margin-top:12px">@csrf
        <x-field name="name" :label="__('Name')" required />
        <x-field name="email" type="email" :label="__('Email')" required />
        <x-field name="password" type="password" :label="__('Password')" required />
        <button class="btn"><x-icon name="plus" size="16" />{{ __('Add a promoter') }}</button>
    </form>
</x-card>
@endif
@endsection
