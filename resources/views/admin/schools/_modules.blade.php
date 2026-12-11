@php($catalogue = \App\Domain\School\Modules\ModuleCatalogue::class)
@php($enabled = old('modules', $school->exists ? $school->enabledModules() : $catalogue::keys()))
<x-card :title="__('Modules')" icon="layers" id="modules-card">
    <p class="muted small">{{ __('A disabled module hides its pages and refuses its permissions for everyone in the school. Role permissions are kept and come back when the module is enabled again.') }}</p>
    @foreach($catalogue::keys() as $module)
        @php($core = $catalogue::isCore($module))
        @php($requires = $catalogue::requires($module))
        <label class="check module-row">
            @if($core)
                <input type="checkbox" checked disabled>
                <input type="hidden" name="modules[]" value="{{ $module }}">
            @else
                <input type="checkbox" name="modules[]" value="{{ $module }}" data-module="{{ $module }}" data-requires="{{ implode(',', $requires) }}" @checked(in_array($module, $enabled, true))>
            @endif
            <strong>{{ __('enums.perm_group.'.$module) }}</strong>
            <span class="muted small">{{ trans_choice(':count permission|:count permissions', count($catalogue::permissions($module))) }}</span>
            @if($core)<span class="badge badge-gray">{{ __('core') }}</span>@endif
            @if($requires)<span class="muted small">— {{ __('requires') }}: {{ collect($requires)->map(fn ($r) => __('enums.perm_group.'.$r))->join(', ') }}</span>@endif
        </label>
    @endforeach
</x-card>
@push('scripts')
<script>
    // Keep the module choice consistent: enabling a module enables its requirements, disabling one disables its dependents.
    (function () {
        const boxes = [...document.querySelectorAll('#modules-card input[data-module]')];
        const box = (key) => boxes.find((b) => b.dataset.module === key);
        const requires = (b) => (b.dataset.requires || '').split(',').filter(Boolean);
        function enable(b) { requires(b).forEach((r) => { const rb = box(r); if (rb && !rb.checked) { rb.checked = true; enable(rb); } }); }
        function disable(key) { boxes.filter((b) => b.checked && requires(b).includes(key)).forEach((b) => { b.checked = false; disable(b.dataset.module); }); }
        boxes.forEach((b) => b.addEventListener('change', () => b.checked ? enable(b) : disable(b.dataset.module)));
    })();
</script>
@endpush
