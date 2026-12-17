@if($items->hasPages())
    @php $items->withQueryString(); @endphp
    <nav class="pager" aria-label="Halaman data">
        <span>{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }}</span>
        <div>
            @if(!$items->onFirstPage())<a class="icon-btn" href="{{ $items->previousPageUrl() }}" aria-label="Halaman sebelumnya"><svg class="icon"><use href="#i-ChevronLeft"/></svg></a>@endif
            <span>Halaman {{ $items->currentPage() }} / {{ $items->lastPage() }}</span>
            @if($items->hasMorePages())<a class="icon-btn" href="{{ $items->nextPageUrl() }}" aria-label="Halaman berikutnya"><svg class="icon"><use href="#i-ChevronRight"/></svg></a>@endif
        </div>
    </nav>
@endif
