{{-- The page of one loan, for the office and for the member --}}
@push('styles')
<style>
    .ls-muted { color: var(--muted); }
    .sd-box > h2 + .la-table { margin-top: 10px; }
    .ls-next { border-color: #a9c98a; background: #f7fbf0; }
    .ls-next p { margin: 8px 0 18px; }
    .ls-path { margin: 14px 0 0; padding: 0; list-style: none; }
    .fm-side .ls-path li { display: block; position: relative; padding: 0 0 18px 28px; border: 0; }
    .ls-path li::before { content: ''; position: absolute; left: 2px; top: 6px; width: 13px; height: 13px; border-radius: 50%; background: #3f9a0c; }
    .ls-path li:not(:last-child)::after { content: ''; position: absolute; left: 8px; top: 22px; bottom: -4px; width: 1px; background: #a9b8af; }
    .ls-path li.off::before { background: #b42318; }
    .fm-side .ls-path li:last-child { padding-bottom: 0; }
    .ls-path strong, .ls-path span { display: block; }
    .ls-path span { color: var(--muted); }
    .ls-quote { margin: 18px 0 0; padding: 14px 18px; border-radius: 10px; background: #f1f5f2; overflow-wrap: anywhere; }
    .ls-quote strong { display: block; }
    .ls-quote.off { background: #fdf1f0; }
    @media (max-width: 640px) {
        .ls-next .sd-actions .sd-btn { width: 100%; }
    }
</style>
@endpush
