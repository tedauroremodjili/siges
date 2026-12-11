@if ($paginator->hasPages())
<nav class="pagination">
    @if ($paginator->onFirstPage())<span class="muted">«</span>@else<a href="{{ $paginator->previousPageUrl() }}">«</a>@endif
    @if(method_exists($paginator, 'lastPage'))
        @foreach(range(max(1, $paginator->currentPage() - 3), min($paginator->lastPage(), $paginator->currentPage() + 3)) as $p)
            @if($p == $paginator->currentPage())<span class="cur">{{ $p }}</span>@else<a href="{{ $paginator->url($p) }}">{{ $p }}</a>@endif
        @endforeach
    @endif
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">»</a>@else<span class="muted">»</span>@endif
</nav>
@endif
