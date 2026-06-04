@if ($paginator->hasPages())
<nav class="pagination-nav" style="margin-top:1rem;">
    <ul style="list-style:none;display:flex;gap:0.5rem;padding:0;margin:0;">
        @if ($paginator->onFirstPage())
            <li><span class="text-muted">Previous</span></li>
        @else
            <li><a href="{{ $paginator->previousPageUrl() }}">Previous</a></li>
        @endif

        <li class="text-muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</li>

        @if ($paginator->hasMorePages())
            <li><a href="{{ $paginator->nextPageUrl() }}">Next</a></li>
        @else
            <li><span class="text-muted">Next</span></li>
        @endif
    </ul>
</nav>
@endif
