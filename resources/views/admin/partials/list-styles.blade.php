{{-- People and zones in the lists of the administrator; needs admin.loans.partials.styles --}}
@push('styles')
<style>
    .ul-zones { list-style: none; margin: 6px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 4px 28px; }
    .ul-zones a { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 2px 12px; padding: 9px 0; color: #17231c; text-decoration: none; }
    .ul-zones a:hover strong, .ul-zones a[aria-current] strong { color: var(--green); text-decoration: underline; text-underline-offset: 3px; }
    .ul-zones strong { font-weight: 600; overflow-wrap: anywhere; }
    .ul-zones b { font-variant-numeric: tabular-nums; }
    .ul-zones span { grid-column: 1 / -1; color: var(--muted); font-size: .9rem; }
    .ul-zones i { grid-column: 1 / -1; height: 8px; border-radius: 0 4px 4px 0; background: linear-gradient(#1f8a3b, #1f8a3b) no-repeat left / var(--part) 100% #e6ece8; }
    .ul-two { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .ul-count { margin: 6px 0 4px; color: var(--muted); }
    .ul-who { display: flex; align-items: center; gap: 12px; }
    .ul-face { flex: none; width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center; object-fit: cover; background: #e6f3d0; color: var(--deep); font: 700 .95rem Montserrat, sans-serif; }
    .ul-role { display: inline-block; padding: 1px 9px; border-radius: 6px; background: var(--deep); color: #fff; font-size: .82rem; font-weight: 600; }
    .sd .la-table .ul-contact a { padding: 0; font-weight: 500; }
    .ul-contact .la-sub { font-size: .86rem; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ul-places { font-size: .86rem; }
    .ul-todo h2 { margin-bottom: 14px; }
    .ul-check { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 16px; }
    .ul-check label { display: flex; align-items: center; gap: 12px; min-height: 44px; margin: 0; cursor: pointer; }
    .ul-check input { width: 20px; height: 20px; accent-color: var(--green); }
    .ul-modal .modal-content { border: 0; border-radius: 16px; }
    .ul-modal .modal-header, .ul-modal .modal-footer { border-color: var(--line); padding: 18px 24px; }
    .ul-modal .modal-body { padding: 20px 24px; }
    .ul-none { color: #8a5a00; font-weight: 500; }
    .sd .ul-late { background: #fdecea; color: #b42318; padding: 2px 9px; border-radius: 6px; font-size: .86rem; font-weight: 600; white-space: nowrap; }
    .sd-state.pending::before { background: #d99a00; }
    .ul-menu .dropdown-menu { min-width: 230px; padding: 8px; border: 1px solid var(--line); border-radius: 12px; box-shadow: 0 10px 28px rgba(6, 61, 32, .16); }
    .sd .ul-menu .dropdown-item { display: flex; align-items: center; gap: 12px; min-height: 44px; padding: 8px 12px; border-radius: 8px; color: #17231c; font-weight: 500; }
    .sd .ul-menu .dropdown-item:hover, .sd .ul-menu .dropdown-item:focus { background: #eff6e4; }
    .sd .ul-menu .dropdown-item.danger { color: #b42318; }
    .ul-menu .dropdown-item i { width: 18px; text-align: center; }
    .ul-menu > .sd-btn { width: 46px; }
    @media (min-width: 1200px) { .la-table .ul-wide { min-width: 200px; } .la-table .ul-zone { min-width: 165px; } .la-table td { padding-right: 16px; } .sd .la-table .num { padding-right: 20px; } }
    @media (max-width: 1150px) { .ul-two { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 640px) {
        /* Shorter boxes: the list comes sooner */
        .ul-todo .sd-todo li { grid-template-columns: 40px minmax(0, 1fr) auto; gap: 12px; padding: 10px 0; }
        .ul-todo .sd-todo li > i { width: 40px; height: 40px; }
        .ul-todo .sd-todo li div span { display: none; }
        .ul-todo .sd-todo .sd-btn { grid-column: auto; min-height: 44px; padding: 8px 14px; }
        .ul-zones { grid-template-columns: 1fr 1fr; gap: 2px 18px; }
        .ul-zones strong { font-size: .86rem; }
        #list .la-filter { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        #list .la-filter > div:first-of-type, #list .la-filter > .sd-btn { grid-column: 1 / -1; }
        .ul-contact .la-sub { max-width: 220px; }
        .sd .la-table td:first-child { display: block; text-align: left; }
        .sd .la-table td:first-child::before { content: none; }
        .la-acts .ul-menu { flex: none; }
        .ul-menu > .sd-btn { flex: none; width: 52px; }
    }
</style>
@endpush
