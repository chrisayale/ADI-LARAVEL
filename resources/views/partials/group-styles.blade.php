{{-- AVEC and tontines; needs admin.loans.partials.styles and partials.form-styles --}}
@push('styles')
<style>
    .gr-form { display: block; }
    .gr-three { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; align-items: start; }
    .gr-pick { max-height: 340px; overflow-y: auto; margin-top: 12px; border: 1px solid var(--line); border-radius: 10px; }
    .fm .gr-pick label { display: flex; align-items: center; gap: 12px; min-height: 46px; margin: 0; padding: 6px 14px; cursor: pointer; font-weight: 400; }
    .gr-pick label + label { border-top: 1px solid var(--line); } .gr-pick label:has(:checked) { background: #eff6e4; }
    .gr-hand { display: flex; align-items: center; gap: 12px; padding-right: 14px; } .gr-hand label { flex: 1; } .gr-hand + .gr-hand { border-top: 1px solid var(--line); } .gr-hand:has(:checked) { background: #eff6e4; } .gr-hand:not(:has(:checked)) > :not(label) { visibility: hidden; }
    .gr-pick label input, .gr-check input { flex: none; width: 20px; height: 20px; accent-color: var(--green); }
    .gr-pick span, .gr-check span { flex: 1; } .gr-pick small { color: var(--muted); }
    .fm label.gr-check { display: flex; align-items: flex-start; gap: 12px; margin: 14px 0; cursor: pointer; font-weight: 400; }
    .gr-count { margin: 10px 0 0; font-weight: 600; }
    .gr-small { width: 84px !important; min-height: 44px; padding: 6px 10px; }
    .gr-in { min-height: 44px; padding: 6px 10px; }
    .gr-project { display: grid; gap: 8px; min-width: 200px; text-align: left; } .gr-tick { display: inline-flex; align-items: center; min-width: 44px; min-height: 44px; } .gr-tick input { width: 20px; height: 20px; accent-color: var(--green); }
    .gr-tools details { border-top: 1px solid var(--line); } .gr-tools details:first-of-type { border: 0; }
    .gr-tools summary { min-height: 52px; padding: 14px 0; font-weight: 600; color: var(--green); cursor: pointer; }
    .gr-tools summary { list-style: none; } .gr-tools summary::-webkit-details-marker { display: none; }
    .gr-tools summary::before { content: '+'; display: inline-block; width: 22px; font-size: 1.2em; line-height: 1; } .gr-tools details[open] > summary::before { content: '−'; }
    .gr-tools summary:focus-visible { outline: 3px solid #8ed60a; }
    .gr-tools form { padding: 4px 0 20px; }
    .gr-text { white-space: pre-line; margin: 6px 0 0; }
    .gr-x { min-height: 44px; padding: 0; border: 0; background: none; color: #b42318; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
    .gr-note { margin: 0 0 20px; padding: 14px 18px; border-radius: 12px; background: #fff6d6; color: #5a4300; }
    .gr-services { display: grid; gap: 12px; }
    .fm label.gr-service { display: flex; gap: 14px; margin: 0; padding: 14px 16px; border: 1px solid #a9b8af; border-radius: 12px; cursor: pointer; font-weight: 400; }
    .gr-service:has(:checked) { border-color: var(--green); background: #eff6e4; }
    .gr-service input { flex: none; width: 22px; height: 22px; margin-top: 2px; accent-color: var(--green); } .gr-service strong { display: block; } .gr-service span span { color: var(--muted); }
    @media (max-width: 900px) { .gr-three { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
