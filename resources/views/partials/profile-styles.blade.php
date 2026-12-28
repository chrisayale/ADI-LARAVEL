{{-- Top of the page of a person; needs partials.dashboard-styles --}}
@push('styles')
<style>
    .pf-hero { position: relative; overflow: hidden; margin-bottom: 24px; border-radius: 16px; background: var(--deep); color: #fff; }
    .pf-who { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 20px 28px; padding: clamp(22px, 3vw, 34px); }
    .pf-who h1 { margin: 0 0 8px; font-size: clamp(1.45rem, 3vw, 2.1rem); line-height: 1.2; overflow-wrap: anywhere; }
    .pf-who p { margin: 0; color: #d5e6db; overflow-wrap: anywhere; }
    .pf-role { display: inline-block; margin-right: 6px; padding: 3px 12px; border-radius: 8px; background: #8ed60a; color: var(--deep); font-weight: 700; }
    .pf-who .sd-btn { background: #fff; color: var(--green); }
    .pf-who .sd-btn:hover { background: #e6f3d0; }
    #pf-status:not(:empty) { margin-top: 10px; color: #fff; font-weight: 600; }
    .pf-hero .sd-figures { margin: 0; border-radius: 0; padding-top: 24px; border-top: 1px solid #2b6343; background: none; }
    .pf-hero .sd-figures dd { font-size: clamp(1.35rem, 2.4vw, 2rem); }
    .pf-hero .sd-figures.four dd { font-size: clamp(1.15rem, 1.8vw, 1.9rem); }
    .pf-hero .sd-figures div:first-child { padding-left: clamp(22px, 3vw, 34px); }
    .pf-bar { height: 10px; border-radius: 5px; background: linear-gradient(#3f9a0c, #3f9a0c) no-repeat left / var(--part) 100% #e6ece8; }
    .pf-missing { list-style: none; margin: 0; padding: 0; }
    .fm-side .pf-missing li { display: block; }
    .fm-side .pf-missing li::before { content: none; }
    .pf-missing a { display: flex; justify-content: space-between; align-items: center; gap: 12px; min-height: 46px; padding: 8px 0; border-top: 1px solid var(--line); color: var(--green); font-weight: 600; text-decoration: none; }
    .pf-missing a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .pf-zones { list-style: none; display: flex; flex-wrap: wrap; gap: 10px; margin: 16px 0 0; padding: 0; }
    .pf-zones li { padding: 9px 16px; border-radius: 10px; background: #e6f3d0; color: var(--deep); font-weight: 600; }
    @media (max-width: 760px) {
        .pf-who { grid-template-columns: minmax(0, 1fr); justify-items: center; text-align: center; }
        .pf-who .sd-btn { width: 100%; }
        .pf-hero .sd-figures dd { font-size: 1.2rem; }
        .pf-hero .sd-figures.four div:nth-child(odd) { padding-left: 22px; }
    }
    @media (max-width: 640px) {
        .pf-hero .sd-figures:not(.four) { grid-template-columns: minmax(0, 1fr); padding-top: 6px; }
        .pf-hero .sd-figures:not(.four) div { flex-direction: row-reverse; justify-content: space-between; align-items: center; gap: 16px; margin: 0 20px; padding: 13px 0 !important; }
        .pf-hero .sd-figures:not(.four) div + div { border-left: 0; border-top: 1px solid #2b6343; }
        .pf-hero .sd-figures:not(.four) dt { font-size: 1rem; }
    }
</style>
@endpush
