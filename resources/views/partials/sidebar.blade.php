{{--
    Double sidebar: a narrow rail of module icons (with the round logo medallion on top)
    and a panel listing the pages of the selected module. Built on ModuleMenu, so it
    follows the user's permissions and the modules enabled for the school.
--}}
@php($r = request()->route()?->getName() ?? '')
@php($menu = \App\Http\Navigation\ModuleMenu::for(auth()->user(), $currentSchool))
@php($isActive = fn ($item) => str_starts_with($r, $item['match']))
@php($current = collect($menu)->first(fn ($g) => collect($g['items'])->contains($isActive))['key'] ?? ($menu[0]['key'] ?? null))
@php($schoolLogo = $currentSchool?->logo_path && \App\Domain\School\Branding\Theme::for($currentSchool)->showLogo)
@php($short = ['academic' => 'Academic', 'admin' => 'Admin', 'portal' => 'My year'])
@php($railIcon = ['general' => 'megaphone']) {{-- "home" is already the dashboard button --}}
<aside class="sidebar" id="sidebar">
    <div class="rail">
        <a href="{{ route('dashboard') }}" class="rail-logo" title="{{ $currentSchool?->name ?? 'SIGES' }}">
            <img src="{{ $schoolLogo ? asset('storage/'.$currentSchool->logo_path) : asset('logo-emblem.png') }}" alt="{{ $currentSchool?->name ?? 'SIGES' }}">
        </a>
        <a href="{{ route('dashboard') }}" class="rail-btn {{ $r === 'dashboard' ? 'active' : '' }}" title="{{ __('Dashboard') }}">
            <x-icon name="home" /><span>{{ __('Home') }}</span>
        </a>
        @foreach($menu as $g)
            <button type="button" class="rail-btn {{ $g['key'] === $current && $r !== 'dashboard' ? 'active' : '' }}" data-group="{{ $g['key'] }}" title="{{ __($g['label']) }}" aria-controls="panel-{{ $g['key'] }}">
                <x-icon :name="$railIcon[$g['key']] ?? $g['icon']" /><span>{{ __($short[$g['key']] ?? $g['label']) }}</span>
            </button>
        @endforeach
        <button type="button" class="rail-btn rail-collapse" data-panel-toggle aria-controls="sidebar-panel" aria-expanded="true"
                title="{{ __('Collapse the menu') }}" data-label-open="{{ __('Collapse the menu') }}" data-label-closed="{{ __('Expand the menu') }}">
            <x-icon name="chevron" /><span class="sr-only">{{ __('Collapse the menu') }}</span>
        </button>
    </div>

    <div class="panel" id="sidebar-panel">
        <div class="panel-head">
            {{-- Acronym only (the logo is in the rail): the school's code, or SIGES on the platform. --}}
            <span class="panel-sigle">{{ $currentSchool?->code ?? 'SIGES' }}</span>
            <strong>{{ $currentSchool?->name ?? __('SIGES platform') }}</strong>
        </div>
        @foreach($menu as $g)
            <nav class="panel-group" id="panel-{{ $g['key'] }}" data-group="{{ $g['key'] }}" @if($g['key'] !== $current) hidden @endif>
                <h6>{{ __($g['label']) }}</h6>
                @foreach($g['items'] as $item)
                    <a href="{{ route($item['route']) }}" class="nav {{ $isActive($item) ? 'active' : '' }}">
                        <x-icon :name="$item['icon']" />
                        <span>{{ __($item['label']) }}<small>{{ __($item['hint']) }}</small></span>
                    </a>
                @endforeach
            </nav>
        @endforeach
        <div class="side-foot">{{ __('Learn') }} · {{ __('Succeed') }} · {{ __('Grow') }}</div>
    </div>
</aside>
<div class="side-backdrop" onclick="document.body.classList.remove('nav-open')"></div>
<script>
    // Rail buttons switch the panel to the chosen module without leaving the page.
    // The panel can be collapsed (button at the bottom of the rail, or the active module again)
    // and comes back when a module is chosen; the choice is remembered on this device.
    (function () {
        const side = document.getElementById('sidebar');
        const root = document.documentElement;
        const toggle = side.querySelector('[data-panel-toggle]');
        const desktop = matchMedia('(min-width: 901px)');
        const sync = function () {
            const closed = root.classList.contains('panel-collapsed');
            const label = closed ? toggle.dataset.labelClosed : toggle.dataset.labelOpen;
            toggle.setAttribute('aria-expanded', closed ? 'false' : 'true');
            toggle.title = label;
            toggle.querySelector('.sr-only').textContent = label;
        };
        const setCollapsed = function (closed) {
            root.classList.toggle('panel-collapsed', closed);
            try { localStorage.setItem('siges.panel', closed ? 'collapsed' : 'open'); } catch (e) {}
            sync();
        };
        toggle.addEventListener('click', () => setCollapsed(! root.classList.contains('panel-collapsed')));
        side.querySelectorAll('.rail-btn[data-group]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const visible = side.querySelector('.panel-group:not([hidden])');
                if (desktop.matches && ! root.classList.contains('panel-collapsed') && visible && visible.dataset.group === btn.dataset.group && btn.classList.contains('active')) {
                    setCollapsed(true);
                    return;
                }
                side.querySelectorAll('.rail-btn').forEach((b) => b.classList.toggle('active', b === btn));
                side.querySelectorAll('.panel-group').forEach((p) => { p.hidden = p.dataset.group !== btn.dataset.group; });
                setCollapsed(false);
            });
        });
        sync();
    })();
</script>
