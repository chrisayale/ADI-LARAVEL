{{-- Pages of the collector, mostly read on a phone --}}
@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@push('styles')
<style>
    .sd .cp-tel { padding: 0; display: inline-flex; align-items: center; gap: 8px; min-height: 32px; color: var(--green); font-weight: 600; white-space: nowrap; }
    .cp-zones { list-style: none; margin: 14px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
    .cp-zones a { display: block; height: 100%; padding: 14px 18px; border: 1px solid var(--line); border-radius: 12px; color: #17231c; text-decoration: none; }
    .cp-zones a:hover { border-color: var(--green); }
    .cp-zones strong { display: block; color: var(--green); overflow-wrap: anywhere; }
    .cp-zones span { display: block; color: var(--muted); }
    .cp-sum { margin: 14px 0 0; } .cp-sum div { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-top: 1px solid var(--line); }
    .cp-sum dt { font-weight: 400; color: var(--muted); } .cp-sum dd { margin: 0; font-weight: 700; white-space: nowrap; }
    .cp-sum div:last-child dt, .cp-sum div:last-child dd { color: #17231c; font-weight: 700; font-size: 1.1rem; }
    @media (max-width: 640px) { .cp-buttons { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; width: 100%; } .cp-buttons .sd-btn { padding-inline: 10px; }
        .sd .la-table td.cp-none { display: none; } .cp-members .la-filter > div { grid-column: 1 / -1; } .pf-who .cp-buttons .light { grid-column: 1 / -1; } }
</style>
@endpush
