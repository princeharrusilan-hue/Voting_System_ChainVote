@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-4 pt-6 text-sm">
        <p class="text-muted">
            Showing <span class="mono text-ink">{{ $paginator->firstItem() }}</span>–<span class="mono text-ink">{{ $paginator->lastItem() }}</span>
            of <span class="mono text-ink">{{ $paginator->total() }}</span>
        </p>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm opacity-50" aria-disabled="true">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-sm">Previous</a>
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-sm">Next</a>
            @else
                <span class="btn btn-secondary btn-sm opacity-50" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
