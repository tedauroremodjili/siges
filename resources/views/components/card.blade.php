@props(['title' => null, 'icon' => null, 'flush' => false])
{{-- Standard panel. <x-card title="…" icon="…" flush> … <x-slot:actions>…</x-slot:actions></x-card> --}}
<section {{ $attributes->class(['card', 'card-flush' => $flush]) }}>
    @if($title || isset($actions))
        <header class="card-head">
            @if($title)<h2>@if($icon)<x-icon :name="$icon" size="17" />@endif{{ $title }}</h2>@endif
            @isset($actions)<div class="actions">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div class="card-body">{{ $slot }}</div>
</section>
