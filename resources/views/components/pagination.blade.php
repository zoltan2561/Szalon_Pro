@if($paginator->hasPages())
<nav class="admin-pagination" aria-label="{{ __('workspace.lapozas') }}">
    <p>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} / {{ $paginator->total() }} {{ __('workspace.talalat') }}</p>
    <div class="pagination-controls">
        @if($paginator->onFirstPage())
            <span class="pagination-disabled">{{ __('workspace.elozo_oldal') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('workspace.elozo_oldal') }}</a>
        @endif
        <span class="pagination-position">{{ $paginator->currentPage() }}. / {{ $paginator->lastPage() }} {{ __('workspace.oldal') }}</span>
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('workspace.kovetkezo_oldal') }}</a>
        @else
            <span class="pagination-disabled">{{ __('workspace.kovetkezo_oldal') }}</span>
        @endif
    </div>
</nav>
@endif
