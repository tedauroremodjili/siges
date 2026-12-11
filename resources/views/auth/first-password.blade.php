@extends('layouts.app')
@section('title', __('Choose your password'))
@section('subtitle', __('You signed in with the temporary password of your access slip. Choose your own password: you will use it from now on.'))
@section('content')
<x-card :title="__('New password')" icon="shield" style="max-width:520px">
    <form method="POST" action="{{ route('password.first.update') }}">@csrf
        <x-field name="password" type="password" :label="__('New password')" required autocomplete="new-password" :hint="__('At least 8 characters. Keep it secret.')" />
        <x-field name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        <x-form-actions />
    </form>
</x-card>
@endsection
