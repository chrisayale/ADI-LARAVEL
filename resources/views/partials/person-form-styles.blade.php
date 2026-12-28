{{-- Form of a person, with the photo on the side; needs partials.form-styles and partials.photo-styles --}}
@push('styles')
<style>
    .fm-input { scroll-margin-top: calc(var(--header-height, 90px) + 60px); }
    .fm-input[readonly] { background: #eef2ef; color: var(--muted); }
    .pe-photo { display: grid; justify-items: center; gap: 14px; text-align: center; scroll-margin-top: calc(var(--header-height, 90px) + 20px); }
    .pe-photo p { margin: 0; color: var(--muted); }
    .pe-photo .fm-error { color: #b42318; }
    .pe-photo .pf-photo { --deep: #fff; }
    .pe-photo .pf-photo > span { color: #fff; }
    .pe-photo .pf-photo i, .pe-photo .pf-photo:hover i { background: var(--green); color: #fff; }
    .pe-photo .pf-photo:focus-within { outline-color: var(--green); }
    .pe-advice { margin: 12px 0 0; padding-left: 20px; color: var(--muted); display: grid; gap: 8px; }
    .pe-advice li { display: list-item !important; }
    .pe-advice li::before { content: none !important; }
    .fm label.pe-show { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; margin: 8px 0 0; cursor: pointer; }
    .pe-show input { width: 18px; height: 18px; accent-color: var(--green); }
    @media (max-width: 1150px) { .fm-side.pe-first { order: -1; } .pe-tips { display: none; } }
</style>
@endpush
