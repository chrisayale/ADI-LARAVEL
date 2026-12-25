@if ($list->hasPages())
    <nav class="la-pages" aria-label="{{ __('la_pages') }}">
        <span>{{ __('la_range', ['from' => $list->firstItem(), 'to' => $list->lastItem(), 'total' => $list->total()]) }}</span>
        <div>
            @if (! $list->onFirstPage()) <a class="sd-btn light" rel="prev" href="{{ $list->previousPageUrl() }}">{{ __('la_prev') }}</a> @endif
            @if ($list->hasMorePages()) <a class="sd-btn light" rel="next" href="{{ $list->nextPageUrl() }}">{{ __('la_next') }}</a> @endif
        </div>
    </nav>
@endif
