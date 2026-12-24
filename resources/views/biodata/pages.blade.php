@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pages">
        @unless ($paginator->onFirstPage()) <a class="button quiet small" href="{{ $paginator->previousPageUrl() }}">Newer</a> @endunless
        @if ($paginator->hasMorePages()) <a class="button quiet small" href="{{ $paginator->nextPageUrl() }}">Older</a> @endif
    </nav>
@endif
