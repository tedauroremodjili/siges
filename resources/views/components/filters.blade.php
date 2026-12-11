@props(['action' => null, 'keep' => []])
{{-- Standard GET filter bar for every list. Put <x-field>/<x-select> inside; Filter and Reset buttons are added. --}}
<form method="GET" action="{{ $action ?? url()->current() }}" {{ $attributes->class(['filters']) }}>
    @foreach($keep as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
    <span class="filters-icon"><x-icon name="filter" size="16" /></span>
    {{ $slot }}
    <div class="filters-buttons">
        <button class="btn btn-primary btn-sm"><x-icon name="search" size="15" />{{ __('Filter') }}</button>
        @if(collect(request()->except(array_merge(['page'], array_keys($keep))))->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty())
            <a class="btn btn-sm btn-ghost" href="{{ url()->current().($keep ? '?'.http_build_query($keep) : '') }}">{{ __('Reset') }}</a>
        @endif
    </div>
</form>
