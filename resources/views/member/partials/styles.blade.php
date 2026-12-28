{{-- Pages of the member, mostly read on a phone --}}
@include('collector.partials.styles')
@push('styles')
<style>
    .mb-bar { height: 10px; margin: 16px 0 6px; border-radius: 5px; background: linear-gradient(#3f9a0c, #3f9a0c) no-repeat left / var(--part) 100% #e6ece8; }
    .mb-muted { margin: 0; color: var(--muted); }
    .mb-nums { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 14px 20px; margin: 16px 0 0; }
    .mb-nums dt { font-weight: 400; color: var(--muted); font-size: .92rem; } .mb-nums dd { margin: 0; font-weight: 700; font-size: 1.1rem; }
    .mb-say { margin: 16px 0; padding: 14px 18px; border-radius: 10px; background: #f3f8ec; overflow-wrap: anywhere; }
    .mb-say.late { background: #fdf1f0; }
    .mb-item { padding: 20px 0; border-top: 1px solid var(--line); }
    .mb-item:first-of-type { border-top: 0; padding-top: 8px; } .mb-item:last-of-type { padding-bottom: 0; }
    .mb-item h3 { margin: 0; font: 700 1.05rem Montserrat, sans-serif; }
    .mb-steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 16px 0 0; padding: 0; list-style: none; }
    .mb-steps li { padding-top: 10px; border-top: 5px solid #dbe4de; color: var(--muted); font-size: .92rem; line-height: 1.3; }
    .mb-steps li.done { border-color: #3f9a0c; color: #17231c; font-weight: 600; }
    .mb-contact dd { white-space: normal; text-align: right; overflow-wrap: anywhere; }
    .mb-box-late { border-color: #e3b5b0; }
    @media (max-width: 640px) { .mb-nums { grid-template-columns: 1fr 1fr; } .mb-item .sd-actions .sd-btn, .mb-loan .sd-actions .sd-btn { flex: 1; } .mb-steps li { font-size: .86rem; } }
    @media print { .mb-noprint { display: none !important; } .ls-rows.long { max-height: none !important; overflow: visible !important; } }
</style>
@endpush
