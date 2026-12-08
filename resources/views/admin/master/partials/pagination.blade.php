@if ($paginator->hasPages())
    <div class="pagination">
        <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>
        <span>
            @if ($paginator->onFirstPage())
                <span class="muted">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif
            &middot;
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
            @else
                <span class="muted">Berikutnya</span>
            @endif
        </span>
    </div>
@endif
