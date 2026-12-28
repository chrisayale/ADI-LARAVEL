{{-- Styles of every receipt, on the screen and on paper; needs partials.dashboard-styles --}}
@push('styles')
<style>
    .rcp { max-width: 560px; margin: 0 auto 24px; padding: clamp(20px, 4vw, 36px); background: #fff; border: 1px solid var(--line); border-radius: 16px; }
    .rcp header { padding-bottom: 18px; border-bottom: 2px solid var(--green); text-align: center; }
    .rcp header h2 { font-size: 1.5rem; }
    .rcp header p { margin: 4px 0 0; color: var(--muted); }
    .rcp-paid { padding: 22px 0 18px; text-align: center; }
    .rcp-paid span { display: block; color: var(--muted); }
    .rcp-paid strong { font: 700 clamp(1.7rem, 6vw, 2.2rem) Montserrat, sans-serif; color: var(--green); }
    .rcp h3 { margin: 24px 0 6px; font-size: 1.05rem; font-weight: 700; }
    .rcp dl { margin: 0; }
    .rcp dl div { display: flex; justify-content: space-between; gap: 20px; padding: 9px 0; border-top: 1px solid var(--line); }
    .rcp dt { font-weight: 400; color: var(--muted); }
    .rcp dt small { display: block; }
    .rcp dd { margin: 0; text-align: right; font-weight: 500; overflow-wrap: anywhere; }
    .rcp .num { flex-shrink: 0; white-space: nowrap; padding: 0; font-variant-numeric: tabular-nums; }
    .rcp dl .sum { border-top: 2px solid #17231c; }
    .rcp dl .sum dt, .rcp dl .sum dd { color: #17231c; font-weight: 700; }
    .rcp-notes { margin: 20px 0 0; white-space: pre-line; overflow-wrap: anywhere; }
    .rcp-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-top: 64px; text-align: center; }
    .rcp-sign div { padding-top: 8px; border-top: 1px solid #17231c; }
    .rcp-sign span { display: block; color: var(--muted); font-size: .92rem; }
    .rcp footer { margin-top: 28px; text-align: center; color: var(--muted); font-size: .95rem; }
    .rcp-bar { max-width: 560px; margin: 0 auto 20px; display: flex; flex-wrap: wrap; gap: 12px; }
    .rcp-bar .sd-btn { flex: 1 0 auto; border: 1px solid var(--green); }
    @media print {
        @page { margin: 10mm; }
        body, .main-wrapper, .main-content { margin: 0 !important; padding: 0 !important; background: #fff !important; min-height: 0 !important; }
        .sidebar, .overlay, .header, .main-wrapper > footer, .toast-container, .toast, .alert, .rcp-bar { display: none !important; }
        .sd { padding: 0; }
        .rcp { max-width: 120mm; margin: 0 auto; padding: 0; border: 0; font-size: 10pt; line-height: 1.35; }
        .rcp dl div { padding: 5px 0; }
        .rcp h3 { margin-top: 14px; font-size: 11pt; }
        .rcp-paid { margin: 0; padding: 12px 0; }
        .rcp-paid strong { font-size: 18pt; }
        .rcp-sign { margin-top: 48px; }
        .rcp footer { margin-top: 14px; font-size: 9pt; }
        .rcp section, .rcp dl div, .rcp-sign { break-inside: avoid; }
    }
</style>
@endpush

@push('scripts')
<script>
    // ?print=true opens the print window at once
    if (new URLSearchParams(location.search).get('print') === 'true') window.addEventListener('load', () => window.print());
</script>
@endpush
