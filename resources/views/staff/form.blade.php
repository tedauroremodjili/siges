@extends('layouts.app')
@section('title', $member->exists ? $member->full_name : __('New staff member'))
@section('actions')<a class="btn btn-ghost" href="{{ $member->exists ? route('staff.show', $member) : route('staff.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Staff') }}</a>@endsection
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $member->exists ? route('staff.update', $member) : route('staff.store') }}">
    @csrf @if($member->exists) @method('PUT') @endif
    <div class="grid g2">
        <x-card :title="__('Identity')" icon="user">
            <x-photo-input :current="photo_src($member->photo_path)" :initials="$member->exists ? mb_strtoupper(mb_substr($member->last_name, 0, 1).mb_substr($member->first_name, 0, 1)) : '?'" />
            <div class="form-grid">
                <x-field name="staff_number" :label="__('Staff number')" :value="$member->staff_number" required />
                <x-field name="position" :label="__('Position')" :value="$member->position" required :placeholder="__('Teacher, Secretary, Accountant...')" />
                <x-field name="last_name" :label="__('Last name')" :value="$member->last_name" required />
                <x-field name="first_name" :label="__('First name')" :value="$member->first_name" required />
                <x-field name="phone" :label="__('Phone')" :value="$member->phone" />
                <x-field name="email" type="email" :label="__('Email')" :value="$member->email" />
                <x-field name="hired_on" type="date" :label="__('Hire date')" :value="$member->hired_on?->toDateString()" />
            </div>
            <x-field name="address" :label="__('Address')" :value="$member->address" />
            <input type="hidden" name="is_teacher" value="0">
            <label class="check"><input type="checkbox" name="is_teacher" value="1" @checked(old('is_teacher', $member->is_teacher))> {{ __('Teaches') }}</label>
        </x-card>
        <x-card :title="__('Subjects taught')" icon="book">
            @foreach($subjects as $s)
                <label class="check"><input type="checkbox" name="subjects[]" value="{{ $s->id }}" @checked(in_array($s->id, old('subjects', $selected)))> {{ $s->name }}</label>
            @endforeach
        </x-card>
    </div>
    <x-form-actions :cancel="$member->exists ? route('staff.show', $member) : route('staff.index')" />
</form>
@endsection
