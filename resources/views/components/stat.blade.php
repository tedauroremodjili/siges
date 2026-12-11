@props(['label', 'value', 'icon' => 'chart', 'tone' => 'blue', 'href' => null, 'hint' => null])
{{-- One cell of the summary line (wrap several in <div class="stats">). tone only carries meaning: red = needs attention, gold = sealed/final. --}}
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['stat', 'stat-'.$tone]) }}>
    <span class="l">{{ $label }}</span>
    <span class="v">{{ $value }}</span>
    @if($hint)<span class="h">{{ $hint }}</span>@endif
</{{ $tag }}>
