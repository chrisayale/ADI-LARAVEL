{{-- Top of a report. $current: route; $title, $intro; $query: what the Excel file must follow --}}
@push('styles')
<style>
    .rp-nav { margin-bottom: 24px; }
    .rp-quick { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 18px; }
    .rp-quick a { display: inline-flex; align-items: center; min-height: 44px; color: var(--green); font-weight: 600; }
    .rp-error { margin-bottom: 20px; }
    .rp-facts { margin: 6px 0 0; } .rp-facts div { display: flex; justify-content: space-between; align-items: baseline; gap: 16px; padding: 12px 0; border-top: 1px solid var(--line); }
    .rp-facts dt { font-weight: 400; color: var(--muted); } .rp-facts dd { margin: 0; font-weight: 700; text-align: right; } .rp-facts small { display: block; font-weight: 400; }
    .rp-total td { font-weight: 700; border-top: 2px solid var(--green); }
    .rp-filter .la-filter > div, .rp-filter .la-filter > div:first-child { flex: 0 1 230px; }
    .rp-filter .la-filter { margin-bottom: 8px; }
    @media (min-width: 1200px) { .sd .rp-table .num { padding-right: 18px; } }
    @media (max-width: 640px) { .la-tabs.rp-nav { flex-wrap: wrap; overflow: visible; margin-inline: 0; padding: 0; } .rp-filter .la-filter > div, .rp-filter .la-filter > div:first-child { flex: 1 1 100%; } }
    @media print {
        @page { size: A4 landscape; margin: 12mm; }
        body * { visibility: hidden; }
        .rp, .rp * { visibility: visible; }
        .rp { position: absolute; inset: 0 0 auto 0; max-width: none; }
        .rp .sd-actions, .rp .rp-nav, .rp .rp-filter, .rp .sd-key + .visually-hidden { display: none !important; }
        .rp .sd-figures { color: #17231c; background: #fff; border: 1px solid #999; padding-bottom: 28px; } .rp .sd-figures dt { color: #333; } .rp .sd-figures svg { display: none; }
        html, body, .main-wrapper, .main-content, .rp { background: #fff !important; }
        /* On paper: a real table, whatever the width of the screen */
        .rp .la-table { display: table !important; width: 100%; font-size: 9.5pt; } .rp .la-table thead { display: table-header-group !important; } .rp .la-table tbody { display: table-row-group !important; }
        .rp .la-table tr { display: table-row !important; } .rp .la-table th, .rp .la-table td { display: table-cell !important; width: auto !important; padding: 5px 8px 5px 0 !important; border-bottom: 1px solid #ccc !important; text-align: left !important; }
        .rp .la-table .num { text-align: right !important; padding-right: 14px !important; } .rp .la-table td::before { content: none !important; }
        .rp .sd-figures { grid-template-columns: repeat(4, 1fr) !important; margin-bottom: 14px; padding-block: 14px; }
        .rp .sd-box { padding: 14px 18px; margin-bottom: 14px; box-shadow: none; } .rp .sd-chart { height: auto !important; } .rp .sd-chart canvas { max-width: 100% !important; height: auto !important; }
        .rp .sd-two { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr) !important; gap: 14px !important; } .rp .sd-two .sd-box, .rp .sd-box:has(.sd-chart) { break-inside: avoid; }
        .rp tr, .rp .sd-chart { break-inside: avoid; }
    }
</style>
@endpush
<div class="sd-head">
    <div><h1>{{ $title }}</h1><p>{{ $intro }}</p></div>
    <div class="sd-actions">
        <button type="button" class="sd-btn light" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i>{{ __('rt_print') }}</button>
        <a class="sd-btn" href="{{ route($current, array_filter($query) + ['format' => 'csv']) }}"><i class="fas fa-file-excel" aria-hidden="true"></i>{{ __('rt_excel') }}</a>
    </div>
</div>
<nav class="la-tabs rp-nav" aria-label="{{ __('rt_nav') }}">
    @foreach (['admin.reports.savings' => 'rt_savings', 'admin.reports.loans' => 'rt_loans', 'admin.reports.financial-summary' => 'rt_money'] as $route => $label)
        <a href="{{ route($route) }}" @if ($route === $current) aria-current="page" @endif>{{ __($label) }}</a>
    @endforeach
</nav>
