@include('collector.partials.styles')
@push('styles')
<style>
    .nt-icon { flex: none; display: grid; place-items: center; width: 44px; height: 44px; border-radius: 12px; background: #e6f3d0; color: var(--green); font-size: 1.1rem; }
    .nt-list { list-style: none; margin: 0; padding: 0; }
    .nt-list li { display: flex; align-items: flex-start; gap: 16px; padding: 18px 0; border-top: 1px solid var(--line); }
    .nt-list li > div:not(.la-acts) { flex: 1; min-width: 0; }
    .nt-list h2 { margin: 0; font-family: inherit; font-size: 1.08rem; font-weight: 500; line-height: 1.4; overflow-wrap: anywhere; }
    .nt-list h2 a { color: #17231c; text-decoration: none; } .nt-list h2 a:hover { color: var(--green); text-decoration: underline; }
    .nt-filter > div { max-width: 320px; }
    .nt-list p { margin: 4px 0; overflow-wrap: anywhere; }
    .nt-new h2 { font-weight: 700; } .nt-new .nt-icon { background: var(--green); color: #fff; }
    .nt-dot { display: inline-block; margin-right: 8px; padding: 1px 9px; border-radius: 6px; background: #8ed60a; color: #063d20; font-size: .85rem; font-weight: 600; vertical-align: 1px; }
    .nt-text { margin: 18px 0 0; white-space: pre-line; overflow-wrap: anywhere; font-size: 1.05rem; line-height: 1.65; }
    .nt-top { display: flex; align-items: flex-start; gap: 16px; } .nt-top h2 { overflow-wrap: anywhere; }
    @media (max-width: 640px) { .nt-list li { flex-wrap: wrap; } .nt-list .la-acts { flex: 1 1 100%; } .nt-filter > div { max-width: none; } }
</style>
@endpush
