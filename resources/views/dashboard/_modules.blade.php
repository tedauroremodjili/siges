{{-- Module index: every module the user can open, grouped like the contents page of a register.
     Built from the same registry as the sidebar (App\Http\Navigation\ModuleMenu). --}}
@php($groups = \App\Http\Navigation\ModuleMenu::for(auth()->user(), $currentSchool))
@if($groups)
<section class="index-sheet">
    <header class="index-head">
        <h2>{{ __('Modules') }}</h2>
        <span class="spacer"></span>
        <label class="module-search"><x-icon name="search" size="16" /><input type="search" id="module-search" placeholder="{{ __('Find a module…') }}" autocomplete="off" aria-label="{{ __('Find a module…') }}"></label>
    </header>
    <div class="modules" id="modules">
        @foreach($groups as $group)
            <div class="module">
                <div class="module-head"><h3>{{ __($group['label']) }}</h3><small>{{ count($group['items']) }}</small></div>
                <ul>
                    @foreach($group['items'] as $item)
                        <li data-search="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(__($item['label']).' '.__($item['hint']).' '.__($group['label']))) }}">
                            <a href="{{ route($item['route']) }}"><x-icon :name="$item['icon']" /><span><strong>{{ __($item['label']) }}</strong><em>{{ __($item['hint']) }}</em></span><x-icon name="chevron" size="16" class="chev" /></a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
    <p class="module-empty" id="modules-empty" hidden>{{ __('No module matches this search.') }}</p>
</section>
@push('scripts')
<script>
    (function () {
        const input = document.getElementById('module-search');
        if (!input) return;
        const norm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
        input.addEventListener('input', function () {
            const q = norm(this.value.trim());
            let any = 0;
            document.querySelectorAll('#modules .module').forEach(function (m) {
                let shown = 0;
                m.querySelectorAll('li').forEach(function (li) { const ok = !q || li.dataset.search.includes(q); li.hidden = !ok; shown += ok; });
                m.hidden = shown === 0; any += shown;
            });
            document.getElementById('modules-empty').hidden = any > 0;
        });
    })();
</script>
@endpush
@endif
