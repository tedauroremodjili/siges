@props(['title' => null, 'icon' => null, 'count' => null, 'tableClass' => null])
{{-- Standard list table (table-class="no-stack" keeps the columns on phones). <x-table><x-slot:head><th>…</th></x-slot:head> rows… <x-slot:footer>{{ $items->links() }}</x-slot:footer></x-table> --}}
<section {{ $attributes->class(['card', 'card-flush', 'list-card']) }}>
    @if($title || isset($actions))
        <header class="card-head">
            <h2>@if($icon)<x-icon :name="$icon" size="17" />@endif{{ $title }} @if($count !== null)<span class="count">{{ $count }}</span>@endif</h2>
            @isset($actions)<div class="actions">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div class="table-wrap"><table @if($tableClass) class="{{ $tableClass }}" @endif>
        @isset($head)<thead><tr>{{ $head }}</tr></thead>@endisset
        <tbody>{{ $slot }}</tbody>
    </table></div>
    @isset($footer)<footer class="card-foot">{{ $footer }}</footer>@endisset
</section>
