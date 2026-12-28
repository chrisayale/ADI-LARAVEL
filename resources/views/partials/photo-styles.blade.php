{{-- Round photo, or initials, that opens the choice of a file; needs partials.dashboard-styles --}}
@push('styles')
<style>
    .pf-photo { position: relative; width: 116px; height: 116px; margin: 0; cursor: pointer; }
    .pf-photo img, .pf-photo > span { width: 100%; height: 100%; border-radius: 50%; border: 4px solid #8ed60a; }
    .pf-photo img { display: block; object-fit: cover; background: #fff; }
    .pf-photo > span { display: grid; place-items: center; background: #0b5a2f; font: 700 2.3rem Montserrat, sans-serif; }
    .pf-photo i { position: absolute; right: -4px; bottom: -4px; width: 44px; height: 44px; border: 4px solid var(--deep); border-radius: 50%; display: grid; place-items: center; background: #fff; color: var(--green); }
    .pf-photo:hover i { background: #8ed60a; color: var(--deep); }
    .pf-photo:focus-within { outline: 3px solid #fff; outline-offset: 4px; border-radius: 50%; }
</style>
@endpush
