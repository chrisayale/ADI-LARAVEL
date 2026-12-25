{{-- Tabs, search and rows of the lists; needs partials.dashboard-styles --}}
@push('styles')
<style>
    .rq-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; margin-bottom: 10px; }
    .rq-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
    .rq-tabs a { display: inline-flex; align-items: center; gap: 9px; min-height: 44px; padding: 8px 16px; border: 1px solid var(--line); border-radius: 10px; color: #17231c; font-weight: 500; text-decoration: none; }
    .rq-tabs a:hover { background: #eff6e4; }
    .rq-tabs a[aria-current] { background: var(--green); border-color: var(--green); color: #fff; font-weight: 600; }
    .rq-tabs b { font-variant-numeric: tabular-nums; }
    .rq-search { display: flex; gap: 8px; flex: 0 1 380px; }
    .rq-search input { flex: 1; min-height: 46px; padding: 8px 14px; border: 1px solid #8b9a91; border-radius: 10px; color: #17231c; }
    .rq-search input::placeholder { color: var(--muted); }
    .rq-search input:focus-visible { outline: 3px solid #8ed60a; outline-offset: 1px; }
    .rq-search .sd-btn { border: 0; }
    .rq td span.sub { display: block; color: var(--muted); font-size: .92rem; }
    .rq td .sd-btn { min-height: 44px; padding: 8px 18px; color: #fff; }
    .rq td .sd-btn.light { color: var(--green); }
    .rq td .sd-btn:hover { text-decoration: none; }
    .rq .act { text-align: right; padding-right: 0; }
    .sd-state.pending::before { background: #d99a00; }
    .rq-empty { padding: 44px 16px 32px; text-align: center; }
    .rq-empty > i { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 18px; background: #e6f3d0; color: var(--green); font-size: 1.6rem; }
    .rq-empty p { max-width: 46ch; margin: 8px auto 22px; color: var(--muted); }
    .rq-pages { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-top: 18px; border-top: 1px solid var(--line); color: var(--muted); }
    .rq-pages div { display: flex; gap: 8px; }
    .rq td { overflow-wrap: break-word; }
    .rq td::before { flex-shrink: 0; }
    @media (min-width: 641px) and (max-width: 1250px) { .rq .mm { display: none; } }
    @media (max-width: 640px) {
        .rq-tabs { display: grid; grid-template-columns: 1fr 1fr; width: 100%; }
        .rq-tabs a { justify-content: space-between; }
        .rq-search { flex: 1 0 100%; }
        .rq td.act { display: block; padding-top: 10px; }
        .rq td.act::before { content: none; }
        .rq td.act .sd-btn { display: flex; }
    }
    /* Actions menu of a row */
    .rq-row { display: inline-flex; gap: 8px; }
    .rq-row .rq-more { width: 46px; padding: 0; }
    .rq .dropdown-menu { padding: 8px; border: 1px solid var(--line); border-radius: 12px; box-shadow: 0 10px 28px rgba(6, 61, 32, .16); }
    .rq .dropdown-menu form { margin: 0; }
    .rq td .dropdown-item { display: flex; align-items: center; gap: 12px; min-height: 44px; padding: 8px 14px; border-radius: 8px; color: #17231c; font-weight: 500; text-decoration: none; }
    .rq td .dropdown-item:hover, .rq td .dropdown-item:focus { background: #eff6e4; color: #17231c; }
    .rq td .dropdown-item.danger { color: #b42318; }
    .rq td .dropdown-item i { width: 18px; text-align: center; }
    .rq td a.todo { color: #7a5200; }
    @media (max-width: 640px) { .rq-row { display: flex; } .rq-row > .sd-btn { flex: 1; } }
</style>
@endpush
