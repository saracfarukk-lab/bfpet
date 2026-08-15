@if ($paginator->hasPages())
    @php
        $query = request()->except('page');
        $suffix = $query === [] ? '' : '?'.http_build_query($query);
        $pageUrl = static fn (int $page): string => rtrim($base, '/')
            .($page === 1 ? '/' : '/page/'.$page.'/')
            .$suffix;
        $start = max(1, $paginator->currentPage() - 2);
        $end = min($paginator->lastPage(), $paginator->currentPage() + 2);
    @endphp

    <nav class="flex flex-wrap items-center justify-center gap-2" aria-label="Sayfalama">
        @if (! $paginator->onFirstPage())
            <a rel="prev" href="{{ $pageUrl($paginator->currentPage() - 1) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm hover:border-gray-400">
                Önceki
            </a>
        @endif

        @if ($start > 1)
            <a href="{{ $pageUrl(1) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm hover:border-gray-400">1</a>
            @if ($start > 2)
                <span class="px-1 text-gray-400" aria-hidden="true">…</span>
            @endif
        @endif

        @foreach (range($start, $end) as $page)
            @if ($page === $paginator->currentPage())
                <span aria-current="page" class="rounded-lg bg-gray-950 px-3 py-2 text-sm text-white">{{ $page }}</span>
            @else
                <a href="{{ $pageUrl($page) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm hover:border-gray-400">{{ $page }}</a>
            @endif
        @endforeach

        @if ($end < $paginator->lastPage())
            @if ($end < $paginator->lastPage() - 1)
                <span class="px-1 text-gray-400" aria-hidden="true">…</span>
            @endif
            <a href="{{ $pageUrl($paginator->lastPage()) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm hover:border-gray-400">{{ $paginator->lastPage() }}</a>
        @endif

        @if ($paginator->hasMorePages())
            <a rel="next" href="{{ $pageUrl($paginator->currentPage() + 1) }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm hover:border-gray-400">
                Sonraki
            </a>
        @endif
    </nav>
@endif
