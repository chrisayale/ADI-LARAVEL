{{-- Read-only pages with facts and a column of actions; needs partials.dashboard-styles and partials.form-styles --}}
@push('styles')
<style>
    .dt { margin: 14px 0 0; display: grid; grid-template-columns: minmax(150px, 1fr) minmax(0, 2fr); }
    .dt dt, .dt dd { margin: 0; padding: 12px 16px 12px 0; border-top: 1px solid var(--line); }
    .dt dt { color: var(--muted); font-weight: 400; }
    .dt dd { font-weight: 500; overflow-wrap: anywhere; }
    .dt dd a, .dt-links a { color: var(--green); font-weight: 600; text-underline-offset: 3px; }
    .dt .none { color: var(--muted); font-weight: 400; }
    .dt-text { margin: 12px 0 0; max-width: 70ch; overflow-wrap: anywhere; }
    .dt-side { display: grid; gap: 12px; }
    .dt-side form { margin: 0; }
    .dt-side .sd-btn { width: 100%; white-space: normal; text-align: center; }
    .dt-side p { margin: 0; color: var(--muted); }
    .dt-side .dt { grid-template-columns: minmax(0, 1fr); margin: 0; }
    .dt-side .dt dt { padding-bottom: 0; }
    .dt-side .dt dd { padding-top: 0; border: 0; }
    .fm .sd-btn.danger { background: #b42318; border-color: #b42318; }
    .fm .sd-btn.danger:hover { background: #8c1a11; }
    .fm .sd-btn.light.danger { background: #fff; color: #b42318; border-color: #d9a29d; }
    .fm .sd-btn.light.danger:hover { background: #fdecea; }
    .sd-state.pending::before { background: #d99a00; }
    .dt-note { margin: 0 0 24px; padding: 16px 20px; border: 1px solid #e0bd2c; border-radius: 12px; background: #fffbe6; }
    .dt-note a { color: var(--green); font-weight: 600; }
    @media (max-width: 640px) { .dt { grid-template-columns: minmax(0, 1fr); } .dt dt { padding-bottom: 0; } .dt dd { padding-top: 0; border: 0; } }
</style>
@endpush
