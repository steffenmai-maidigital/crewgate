{{-- Blättern / Paging; $items = Paginator --}}
@if($items->hasPages())
    <nav class="pager" aria-label="{{ __('Seiten') }}">
        @unless($items->onFirstPage())<a class="btn secondary small" href="{{ $items->previousPageUrl() }}" rel="prev"><x-icon name="chevron-left" />{{ __('Neuere') }}</a>@endunless
        @if($items->hasMorePages())<a class="btn secondary small" href="{{ $items->nextPageUrl() }}" rel="next">{{ __('Ältere') }}<x-icon name="chevron-right" /></a>@endif
        <span class="hint">{{ __('Seite :a von :b', ['a' => $items->currentPage(), 'b' => $items->lastPage()]) }}</span>
    </nav>
@endif
