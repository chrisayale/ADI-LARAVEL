{{-- Forms of the platform pages; needs partials.dashboard-styles --}}
@push('styles')
<style>
    .fm { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 24px; align-items: start; }
    .fm-side { position: sticky; top: calc(var(--header-height, 90px) + 20px); }
    .fm-side ol { margin: 14px 0 0; padding: 0; list-style: none; counter-reset: step; display: grid; gap: 16px; }
    .fm-side li { counter-increment: step; display: grid; grid-template-columns: 32px 1fr; gap: 12px; color: var(--muted); }
    .fm-side li::before { content: counter(step); display: grid; place-items: center; width: 32px; height: 32px; border-radius: 50%; background: #e6f3d0; color: var(--green); font-weight: 700; }
    .fm-intro { margin: 4px 0 22px; color: var(--muted); }
    .fm-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
    .fm-wide { grid-column: 1 / -1; }
    .fm label, .fm legend { display: block; margin: 0 0 6px; font-size: 1rem; font-weight: 500; }
    .fm label b { color: #b42318; }
    .fm-input { width: 100%; min-height: 50px; padding: 11px 14px; border: 1px solid #8b9a91; border-radius: 10px; background: #fff; color: #17231c; }
    textarea.fm-input { min-height: 96px; resize: vertical; }
    .fm-input::placeholder { color: #6b7a71; }
    .fm-input:focus { outline: 0; border-color: var(--green); box-shadow: 0 0 0 4px rgba(142, 214, 10, .3); }
    .fm-input[aria-invalid] { border-color: #b42318; }
    .fm-help, .fm-error { margin: 6px 0 0; color: var(--muted); font-size: .92rem; }
    .fm-error { color: #b42318; font-weight: 500; }
    .fm-alert { margin: 0 0 24px; padding: 14px 18px; border-radius: 12px; background: #fdecea; color: #7a1a12; }
    .fm-with { display: flex; gap: 8px; }
    .fm .sd-btn { border: 1px solid var(--green); cursor: pointer; }
    .fm .sd-btn.light { border-color: #a9b8af; }
    .fm .sd-btn:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .fm fieldset { margin: 0; padding: 0; border: 0; }
    .fm-choice { display: flex; flex-wrap: wrap; gap: 10px; }
    .fm label.fm-option { display: inline-flex; align-items: center; gap: 10px; min-height: 48px; margin: 0; padding: 10px 18px; border: 1px solid #8b9a91; border-radius: 10px; cursor: pointer; }
    .fm-option:has(:checked) { border-color: var(--green); background: #eff6e4; font-weight: 600; }
    .fm-option input { width: 18px; height: 18px; accent-color: var(--green); }
    .fm-send { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 24px; }
    @media (max-width: 1150px) { .fm { grid-template-columns: minmax(0, 1fr); gap: 0; } .fm-side { position: static; } }
    @media (max-width: 640px) { .fm-grid { grid-template-columns: minmax(0, 1fr); } .fm-with { flex-wrap: wrap; } .fm-send .sd-btn, .fm-with .sd-btn { width: 100%; white-space: normal; } }
</style>
@endpush
