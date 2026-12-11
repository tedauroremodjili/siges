<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#01285C">
    <title>{{ __('Sign in') }} — SIGES</title>
    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v={{ @filemtime(public_path('css/responsive.css')) }}">
</head>
<body>
<div class="auth">
    <aside class="auth-side">
        <div class="auth-brand">
            <span class="auth-medal"><img src="{{ asset('logo-emblem.png') }}" alt=""></span>
            <span><strong>SIGES</strong><small>{{ __('Integrated School Management System') }}</small></span>
        </div>
        <div class="auth-pitch">
            <h2>{{ __('Your whole school, in one register.') }}</h2>
            <p>{{ __('One platform for students, teachers, marks, exams, timetables and school fees.') }}</p>
            <ul class="auth-list">
                <li><x-icon name="student" size="18" /><span><strong>{{ __('Students') }}</strong>{{ __('Registration, files and enrolments') }}</span></li>
                <li><x-icon name="award" size="18" /><span><strong>{{ __('Marks & report cards') }}</strong>{{ __('Entry, validation and publication') }}</span></li>
                <li><x-icon name="clipboard" size="18" /><span><strong>{{ __('Examinations') }}</strong>{{ __('Rooms, seating and attendance lists') }}</span></li>
                <li><x-icon name="wallet" size="18" /><span><strong>{{ __('School fees') }}</strong>{{ __('Invoices, payments and receipts') }}</span></li>
            </ul>
        </div>
        <div class="auth-foot">
            <span class="tagline"><span>{{ __('Learn') }}</span><span>{{ __('Succeed') }}</span><span>{{ __('Grow') }}</span></span>
            <span>© {{ date('Y') }} SIGES</span>
        </div>
    </aside>
    <div class="login">
        <img class="logo" src="{{ asset('logo-transparent.png') }}" alt="SIGES">
        <h1>{{ __('Sign in') }}</h1>
        <p>{{ __('Access your school space.') }}</p>
        @include('partials.flash')
        {{-- Two ways in: staff (e-mail) and students (matricule). --}}
        @php($studentTab = $errors->has('matricule') || old('matricule') || request('tab') === 'student')
        <div class="login-tabs" role="tablist" aria-label="{{ __('Sign in as') }}">
            <button type="button" role="tab" id="tab-staff" aria-controls="form-staff" aria-selected="{{ $studentTab ? 'false' : 'true' }}">{{ __('Staff') }}</button>
            <button type="button" role="tab" id="tab-student" aria-controls="form-student" aria-selected="{{ $studentTab ? 'true' : 'false' }}">{{ __('Student') }}</button>
        </div>
        <form method="POST" action="{{ url('/login') }}" id="form-staff" role="tabpanel" aria-labelledby="tab-staff" @if($studentTab) hidden @endif>
            @csrf
            <x-field name="email" type="email" :label="__('Email')" required :autofocus="! $studentTab" />
            <x-field name="password" type="password" :label="__('Password')" required />
            <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label></div>
            <button class="btn btn-primary">{{ __('Sign in') }}</button>
        </form>
        <form method="POST" action="{{ route('login.student') }}" id="form-student" role="tabpanel" aria-labelledby="tab-student" @unless($studentTab) hidden @endunless>
            @csrf
            <x-field name="matricule" :label="__('Matricule')" required autocomplete="username" autocapitalize="characters" spellcheck="false" :hint="__('The matricule written on your school card or report card.')" />
            <div class="field"><label class="check"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label></div>
            <button class="btn btn-primary">{{ __('Sign in to my student space') }}</button>
        </form>
        <style>
            .login-tabs{display:grid;grid-template-columns:1fr 1fr;border:1px solid var(--line);border-radius:8px;padding:3px;margin:0 0 18px;background:var(--sheet-2,#f5f7fa)}
            .login-tabs button{border:0;background:none;padding:8px;border-radius:6px;font:inherit;font-weight:600;color:var(--muted);cursor:pointer}
            .login-tabs button[aria-selected=true]{background:var(--card);color:var(--ink,var(--navy));box-shadow:0 0 0 1px var(--line)}
            .login-tabs button:focus-visible{outline:2px solid var(--teal);outline-offset:1px}
        </style>
        <script>
            (function () {
                const tabs = [...document.querySelectorAll('.login-tabs [role=tab]')];
                tabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        tabs.forEach(function (t) {
                            const on = t === tab;
                            t.setAttribute('aria-selected', on ? 'true' : 'false');
                            document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
                        });
                        const first = document.querySelector('#' + tab.getAttribute('aria-controls') + ' input:not([type=hidden])');
                        if (first) first.focus();
                    });
                });
            })();
        </script>
        <div class="locales" style="margin:18px auto 0;width:max-content">
            @foreach(config('siges.locales') as $code => $label)
                <form method="POST" action="{{ route('locale', $code) }}">@csrf<button class="{{ app()->getLocale() === $code ? 'on' : '' }}">{{ $label }}</button></form>
            @endforeach
        </div>
    </div>
</div>
</body>
</html>
