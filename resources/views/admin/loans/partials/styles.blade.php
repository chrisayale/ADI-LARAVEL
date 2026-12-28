{{-- Styles of the loan lists --}}
@include('partials.dashboard-styles')

@push('styles')
<style>
    .la-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; margin: 0 0 20px; }
    .la-filter > div:first-child { flex: 1 1 280px; }
    .la-filter > div { flex: 0 1 200px; }
    .la-filter label { display: block; margin-bottom: 6px; font-weight: 500; }
    .la-filter input, .la-filter select { width: 100%; height: 46px; padding: 0 14px; border: 1px solid #a9b8af; border-radius: 10px; background-color: #fff; color: #17231c; }
    .la-filter input:focus, .la-filter select:focus { outline: 3px solid #8ed60a; outline-offset: 1px; }
    .sd button.sd-btn { border: 0; }
    .sd button.sd-btn.light { border: 1px solid #a9b8af; }
    .sd button:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .la-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
    .la-tabs a { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 14px; border: 1px solid var(--line); border-radius: 10px; color: #17231c; text-decoration: none; white-space: nowrap; }
    .la-tabs a:hover { border-color: var(--green); }
    .la-tabs b { color: var(--muted); font-variant-numeric: tabular-nums; }
    .la-tabs a[aria-current] { background: var(--green); border-color: var(--green); color: #fff; font-weight: 600; }
    .la-tabs a[aria-current] b { color: #fff; }
    .la-sub { display: block; color: var(--muted); font-size: .92rem; }
    .la-table td:first-child a { padding: 0; }
    .la-table .num .la-sub { white-space: nowrap; }
    .la-state::before { background: var(--dot); }
    .la-acts { display: flex; justify-content: flex-end; gap: 8px; }
    .la-nw { white-space: nowrap; }
    .la-acts form { margin: 0; }
    .la-acts .sd-btn { min-height: 44px; padding: 8px 14px; }
    .sd .la-acts a.sd-btn { padding: 8px 14px; display: inline-flex; color: var(--green); }
    .la-pages { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-top: 18px; border-top: 1px solid var(--line); color: var(--muted); }
    .la-pages div { display: flex; gap: 8px; }
    .la-empty { padding: 34px 0 20px; text-align: center; }
    .la-empty > i { width: 60px; height: 60px; border-radius: 16px; display: inline-grid; place-items: center; background: #e6f3d0; color: var(--green); font-size: 1.5rem; }
    .la-empty strong { display: block; margin: 14px 0 4px; font-size: 1.1rem; }
    .la-empty p { max-width: 46ch; margin: 0 auto 18px; color: var(--muted); }
    .la-bar { display: block; width: 100%; max-width: 160px; height: 7px; margin: 6px 0 2px auto; border-radius: 4px; background: linear-gradient(#1f8a3b, #1f8a3b) no-repeat left / var(--part) 100% #e6ece8; }
    .la-warn { color: #b42318; }
    .sd-btn.danger { background: #b42318; }
    .sd-btn.danger:hover { background: #8c1a11; }
    .sd-btn.light.danger { background: #fff; color: #b42318; border-color: #d9a29d; }
    .sd-btn.light.danger:hover { background: #fdecea; }
    .sd-state.pending::before { background: #d99a00; }
    .la-error { margin: 0 0 20px; padding: 12px 16px; border: 1px solid #f0b9b4; border-radius: 10px; background: #fdf1f0; color: #8f1c13; }
    .sd-figures.three { grid-template-columns: repeat(3, 1fr); }
    .sd-figures.three dd { font-size: clamp(1.25rem, 2vw, 1.9rem); }
    .sd .la-acts a.sd-btn:not(.light) { color: #fff; }
    .la-acts .sd-btn.danger { color: #b42318; }
    /* On a tablet, each loan is a card: a table would not fit beside the menu */
    @media (min-width: 641px) and (max-width: 1199px) {
        .sd .la-table thead { display: none; }
        .sd .la-table, .sd .la-table tbody { display: block; }
        .sd .la-table tr { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px 20px; padding: 16px 0; border-top: 1px solid var(--line); }
        .sd .la-table td, .sd .la-table .num { padding: 0; border: 0; text-align: left; }
        .sd .la-table td::before { content: attr(data-label); display: block; margin-bottom: 2px; color: var(--muted); font-size: .86rem; }
        .sd .la-table td:last-child:not([data-label]) { grid-column: 1 / -1; }
        .sd .la-table td:last-child:not([data-label])::before { content: none; }
        .la-table .la-acts { justify-content: flex-start; }
        .la-table .la-bar { margin-left: 0; }
    }
    /* Many columns: the buttons go under each other until the screen is wide enough */
    @media (min-width: 1200px) and (max-width: 1500px) {
        .la-tight .la-acts { flex-direction: column; gap: 6px; }
        .la-tight .la-acts .sd-btn { width: 100%; min-height: 38px; padding: 5px 12px; justify-content: center; }
    }
    @media (max-width: 640px) {
        .sd-figures.three { grid-template-columns: 1fr 1fr; row-gap: 22px; }
        .sd-figures.three div:nth-child(3) { border-left: 0; }
        .la-acts { flex-wrap: wrap; }
        .la-filter > div, .la-filter > div:first-child, .la-filter .sd-btn { flex: 1 1 100%; }
        .la-tabs { flex-wrap: nowrap; overflow-x: auto; margin-inline: -18px; padding: 4px 18px 8px; }
        .la-tabs a { flex: none; }
        .sd .la-table td:last-child:not([data-label])::before { content: none; }
        .la-acts, .la-acts form { flex: 1; }
        .la-acts .sd-btn { flex: 1; width: 100%; }
        .sd .la-table td::before { flex: none; }
    }
</style>
@endpush
