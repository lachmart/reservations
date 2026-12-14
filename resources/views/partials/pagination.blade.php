{{-- Catalog pagination in Czech and the site's own colours (Laravel's default is English and grey).
     On phones only the arrows and the current page show, so the row never wraps. --}}
@if ($paginator->hasPages())
    @php($pageCls = 'inline-flex h-10 min-w-10 items-center justify-center rounded-lg border px-3 text-sm font-semibold transition-colors')
    <nav role="navigation" aria-label="Stránkování" class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
        <p class="text-sm text-muted">
            Zobrazeno <span class="font-semibold text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            z <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="{{ $pageCls }} cursor-default border-line text-faint" aria-disabled="true" aria-label="Předchozí">←</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $pageCls }} border-line bg-surface text-ink hover:border-accent" aria-label="Předchozí">←</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="{{ $pageCls }} hidden cursor-default border-transparent text-faint sm:inline-flex">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="{{ $pageCls }} border-accent" style="background:var(--accent);color:var(--accent-ink)" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="{{ $pageCls }} hidden border-line bg-surface text-ink hover:border-accent sm:inline-flex" aria-label="Strana {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $pageCls }} border-line bg-surface text-ink hover:border-accent" aria-label="Další">→</a>
            @else
                <span class="{{ $pageCls }} cursor-default border-line text-faint" aria-disabled="true" aria-label="Další">→</span>
            @endif
        </div>
    </nav>
@endif
