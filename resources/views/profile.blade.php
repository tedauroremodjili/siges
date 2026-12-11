@extends('layouts.app')
@section('title', __('My profile'))
@section('subtitle', $school?->name ?? __('SIGES platform'))
@section('content')
@php
    // ID photo of the student or staff member behind the account (optional).
    $photo = photo_src($student?->photo_path ?? $staff?->photo_path);
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
@endphp
<div class="profile">
    {{-- Identity sheet: who the account is, and what it is linked to in the school. --}}
    <aside class="profile-side">
        <section class="card profile-id">
            <div class="profile-avatar">@if($photo)<img src="{{ $photo }}" alt="">@else{{ $initials ?: '?' }}@endif</div>
            <h2 class="profile-name">{{ $user->name }}</h2>
            <div class="profile-mail">{{ $user->email }}</div>
            <div class="profile-roles">
                @if($user->isSuperAdmin())<span class="badge badge-seal">{{ __('Super Administrator') }}</span>@endif
                @foreach($user->roles as $role)<span class="badge badge-blue">{{ $role->name }}</span>@endforeach
            </div>
            <dl class="kv">
                @if($school)<dt>{{ __('School') }}</dt><dd>{{ $school->name }}</dd>@endif
                <dt>{{ __('Language') }}</dt><dd>{{ config('siges.locales.'.$user->locale, $user->locale) }}</dd>
                <dt>{{ __('Member since') }}</dt><dd>{{ $user->created_at?->format('d/m/Y') ?? '—' }}</dd>
                <dt>{{ __('Last sign-in') }}</dt><dd>{{ $user->last_login_at?->format('d/m/Y H:i') ?? '—' }}</dd>
            </dl>
        </section>

        @if($staff)
        <x-card :title="__('Staff file')" icon="briefcase">
            <x-slot:actions>@can('staff.view')<a class="btn btn-sm btn-ghost" href="{{ route('staff.show', $staff) }}">{{ __('Open') }}</a>@endcan</x-slot:actions>
            <dl class="kv">
                <dt>{{ __('Staff number') }}</dt><dd><code>{{ $staff->staff_number }}</code></dd>
                <dt>{{ __('Position') }}</dt><dd>@if($staff->position){{ $staff->position }}@elseif($staff->is_teacher)<span class="badge badge-teal">{{ __('teacher') }}</span>@else — @endif</dd>
                @if($staff->subjects->isNotEmpty())<dt>{{ __('Subjects') }}</dt><dd>{{ $staff->subjects->pluck('name')->join(', ') }}</dd>@endif
                <dt>{{ __('Status') }}</dt><dd>{!! status_badge($staff->status) !!}</dd>
            </dl>
            @if($assignments->isNotEmpty())
                <h3 class="profile-sub">{{ __('Classes & subjects') }} · {{ $year->name }}</h3>
                @foreach($assignments as $a)
                    <div class="list-item"><strong>{{ $a->schoolClass->name }}</strong><span class="muted">{{ $a->subject->name }}</span></div>
                @endforeach
            @endif
        </x-card>
        @endif

        @if($student)
        <x-card :title="__('Student file')" icon="student">
            <x-slot:actions>@can('portal.view')<a class="btn btn-sm btn-ghost" href="{{ route('portal.index') }}">{{ __('My space') }}</a>@endcan</x-slot:actions>
            <dl class="kv">
                <dt>{{ __('Permanent matricule') }}</dt><dd><code>{{ $student->matricule }}</code></dd>
                @if($enrollment)
                    <dt>{{ __('Class') }}</dt><dd>{{ $enrollment->schoolClass?->name }}</dd>
                    <dt>{{ __('Annual matricule') }}</dt><dd><code>{{ $enrollment->annual_matricule }}</code></dd>
                @endif
                <dt>{{ __('Status') }}</dt><dd>{!! status_badge($student->status) !!}</dd>
            </dl>
        </x-card>
        @endif

        @if($children->isNotEmpty())
        <x-card :title="__('My children')" icon="users">
            <x-slot:actions>@can('portal.view')<a class="btn btn-sm btn-ghost" href="{{ route('portal.index') }}">{{ __('My space') }}</a>@endcan</x-slot:actions>
            @foreach($children as $child)
                <div class="list-item">
                    <span><strong>{{ $child->full_name }}</strong><br><code class="small">{{ $child->matricule }}</code></span>
                    <span class="muted" style="margin-left:auto">{{ $child->enrollments->first()?->schoolClass?->name ?? '—' }}</span>
                </div>
            @endforeach
        </x-card>
        @endif
    </aside>

    {{-- What the user can change. --}}
    <form method="POST" class="profile-main">
        @csrf @method('PUT')
        <x-card :title="__('Personal information')" icon="user">
            <div class="form-grid">
                <x-field name="name" :label="__('Name')" :value="$user->name" required autocomplete="name" />
                <div class="field"><label for="f-email">{{ __('Email') }}</label><input id="f-email" type="email" value="{{ $user->email }}" disabled>
                    <div class="hint">{{ __('Used to sign in. Ask the school administration to change it.') }}</div></div>
                <x-field name="phone" type="tel" :label="__('Mobile phone (for SMS)')" :value="$user->phone" placeholder="+237 6xx xxx xxx" autocomplete="tel" />
                <x-select name="locale" :label="__('Language')" :options="config('siges.locales')" :value="$user->locale" />
            </div>
        </x-card>

        <x-card :title="__('Receive my notifications')" icon="bell">
            <p class="small muted" style="margin-top:0">{{ __('In-app notifications are always on. The school decides which other channels are available.') }}</p>
            @php($channels = old('channels', $user->notification_channels ?? ['mail', 'sms']))
            <div class="profile-channels">
                @foreach(['mail' => [__('By e-mail'), $user->email, 'mail'], 'sms' => [__('By SMS'), $user->phone ?: __('No phone number yet'), 'bell']] as $key => [$label, $detail, $icon])
                    {{-- A channel switched off by the school keeps the user's choice for when it comes back. --}}
                    @if(! $schoolChannels[$key] && in_array($key, $channels, true))<input type="hidden" name="channels[]" value="{{ $key }}">@endif
                    <label class="channel {{ $schoolChannels[$key] ? '' : 'off' }}">
                        <input type="checkbox" name="channels[]" value="{{ $key }}" @checked(in_array($key, $channels, true)) @disabled(! $schoolChannels[$key])>
                        <x-icon :name="$icon" />
                        <span><strong>{{ $label }}</strong><em>{{ $schoolChannels[$key] ? $detail : __('Switched off by the school') }}</em></span>
                    </label>
                @endforeach
            </div>
        </x-card>

        <x-card :title="__('Change password')" icon="shield">
            <p class="small muted" style="margin-top:0">{{ __('Leave empty to keep your current password. At least 8 characters.') }}</p>
            <div class="form-grid">
                <x-field name="current_password" type="password" :label="__('Current password')" autocomplete="current-password" />
                <x-field name="password" type="password" :label="__('New password')" autocomplete="new-password" />
                <x-field name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" />
            </div>
        </x-card>

        <x-form-actions :cancel="route('dashboard')" />
    </form>
</div>
@endsection
