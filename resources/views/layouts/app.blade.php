<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#01285C">
    <title>@yield('title', 'SIGES') — {{ $currentSchool?->name ?? 'SIGES' }}</title>
    <link rel="preload" href="{{ asset('fonts/inter-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="icon" type="image/png" href="{{ asset('logo.png') }}">
    {{-- The second sidebar remembers whether it was collapsed (applied before paint: no flash). --}}
    <script>try { if (localStorage.getItem('siges.panel') === 'collapsed') document.documentElement.classList.add('panel-collapsed'); } catch (e) {}</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/responsive.css') }}?v={{ @filemtime(public_path('css/responsive.css')) }}">
    {{-- Per-school colours (overrides the CSS variables of app.css) --}}
    @if($currentSchool)<style>{!! \App\Domain\School\Branding\Theme::for($currentSchool)->css() !!}</style>@endif
</head>
<body>
<div class="app">
    @include('partials.sidebar')
    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn menu-toggle" onclick="document.body.classList.toggle('nav-open')" aria-label="{{ __('Menu') }}"><x-icon name="menu" /></button>
            @if($currentSchool)
                <span class="school">{{ $currentSchool->name }}</span>
                @php($activeYear = $currentSchool->activeYear())
                <span class="badge badge-teal hide-sm">{{ $activeYear?->name ?? __('No active year') }}</span>
            @else
                <span class="school">{{ __('SIGES platform') }}</span>
            @endif
            <span class="spacer"></span>
            <div class="locales hide-sm">
                @foreach(config('siges.locales') as $code => $label)
                    <form method="POST" action="{{ route('locale', $code) }}">@csrf
                        <button class="{{ app()->getLocale() === $code ? 'on' : '' }}" title="{{ $label }}">{{ strtoupper($code) }}</button>
                    </form>
                @endforeach
            </div>
            @php($unread = auth()->user()->unreadNotifications()->count())
            <a href="{{ route('notifications') }}" class="icon-btn" title="{{ __('Notifications') }}"><x-icon name="bell" />@if($unread)<span class="dot">{{ $unread }}</span>@endif</a>
            <a href="{{ route('profile') }}" class="user">
                <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="hide-sm">{{ auth()->user()->name }}<small>{{ auth()->user()->roleNames() }}</small></span>
            </a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-btn" title="{{ __('Log out') }}"><x-icon name="logout" /></button></form>
        </header>
        <main class="content">
            @include('partials.flash')
            <div class="page-head">
                <div>
                    <h1>@yield('title')</h1>
                    @hasSection('subtitle')<div class="sub">@yield('subtitle')</div>@endif
                </div>
                <div class="actions">@yield('actions')</div>
            </div>
            @yield('content')
        </main>
    </div>
</div>
<script>
    // Confirmation for destructive / sensitive buttons: <button data-confirm="...">
    document.addEventListener('submit', function (e) {
        const b = e.submitter;
        const msg = (b && b.dataset.confirm) || e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
    // Row-action buttons show only their icon: keep their label as tooltip + accessible name.
    document.querySelectorAll('td.row-actions .btn').forEach(function (b) {
        const label = b.textContent.trim();
        if (!label) return;
        if (!b.title) b.title = label;
        if (!b.hasAttribute('aria-label')) b.setAttribute('aria-label', label);
    });
</script>
<script src="{{ asset('js/responsive.js') }}?v={{ @filemtime(public_path('js/responsive.js')) }}"></script>
@stack('scripts')
</body>
</html>
