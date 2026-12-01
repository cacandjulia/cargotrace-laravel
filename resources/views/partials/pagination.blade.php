@if ($paginator->hasPages())
<div class="flex items-center justify-between gap-3 px-1 pt-4 text-sm text-soft">
  <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} · {{ $paginator->total() }} data</span>
  <div class="flex gap-2">
    @if ($paginator->onFirstPage()) <span class="btn-ghost opacity-40 pointer-events-none">Sebelumnya</span>
    @else <a class="btn-ghost" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a> @endif
    @if ($paginator->hasMorePages()) <a class="btn-ghost" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
    @else <span class="btn-ghost opacity-40 pointer-events-none">Berikutnya</span> @endif
  </div>
</div>
@endif
