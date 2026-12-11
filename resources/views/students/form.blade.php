@extends('layouts.app')
@section('title', $student->exists ? $student->full_name : __('Register a student'))
@section('actions')<a class="btn btn-ghost" href="{{ $student->exists ? route('students.show', $student) : route('students.index') }}"><x-icon name="arrow-left" size="16" />{{ __('Students') }}</a>@endsection
@section('content')
<form method="POST" enctype="multipart/form-data" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}">
    @csrf @if($student->exists) @method('PUT') @endif
    <div class="grid g2">
        <x-card :title="__('Identity')" icon="student">
            <x-photo-input :current="photo_src($student->photo_path)" :initials="$student->exists ? mb_strtoupper(mb_substr($student->last_name, 0, 1).mb_substr($student->first_name, 0, 1)) : '?'" />
            <div class="form-grid">
                <x-field name="last_name" :label="__('Last name')" :value="$student->last_name" required />
                <x-field name="first_name" :label="__('First name')" :value="$student->first_name" required />
                <x-select name="gender" :label="__('Sex')" placeholder="—" :options="['M' => __('Male'), 'F' => __('Female')]" :value="$student->gender" />
                <x-field name="birth_date" type="date" :label="__('Birth date')" :value="$student->birth_date?->toDateString()" />
                <x-field name="birth_place" :label="__('Birth place')" :value="$student->birth_place" />
                <x-field name="phone" :label="__('Phone')" :value="$student->phone" />
                <x-field name="email" type="email" :label="__('Email')" :value="$student->email" />
            </div>
            <x-field name="address" :label="__('Address')" :value="$student->address" />
            <x-field name="matricule" :label="__('Permanent matricule')" :value="$student->matricule" :hint="__('Leave empty to generate it automatically.')" />
            <x-field name="administrative_notes" type="textarea" :label="__('Administrative information')" :value="$student->administrative_notes" />
        </x-card>
        @unless($student->exists)
        <div>
            <x-card :title="__('Enrolment')" icon="clipboard">
                <x-select name="academic_year_id" :label="__('Academic year')" :options="$years->pluck('name', 'id')" :value="$year?->id" required />
                <x-select name="class_id" :label="__('Class')" :options="$classes->pluck('name', 'id')" required placeholder="—" />
                <p class="small muted">{{ __('The annual matricule and the invoice (if fees are configured) are generated automatically.') }}</p>
            </x-card>
            <x-card :title="__('Parent / Guardian')" icon="users">
                <x-field name="guardian[full_name]" :label="__('Full name')" />
                <div class="form-grid">
                    <x-field name="guardian[relationship]" :label="__('Relationship')" :placeholder="__('Father, Mother, Guardian...')" />
                    <x-field name="guardian[phone]" :label="__('Phone')" />
                    <x-field name="guardian[email]" type="email" :label="__('Email')" />
                    <x-field name="guardian[occupation]" :label="__('Occupation')" />
                </div>
                <x-field name="guardian[address]" :label="__('Address')" />
            </x-card>
        </div>
        @endunless
    </div>
    <x-form-actions :cancel="$student->exists ? route('students.show', $student) : route('students.index')" />
</form>
@endsection
