@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="page disabled">‹ Précédent</span>
        @else
            <a class="page" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Précédent</a>
        @endif

        <span class="page-info">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }} · {{ $paginator->total() }} résultat(s)</span>

        @if ($paginator->hasMorePages())
            <a class="page" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant ›</a>
        @else
            <span class="page disabled">Suivant ›</span>
        @endif
    </nav>
@endif
