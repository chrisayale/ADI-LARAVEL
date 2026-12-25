{{-- Menu of the public pages --}}
@push('styles')
<style>
    .site-nav { position: sticky; top: 0; z-index: 1030; background: #fff; border-bottom: 1px solid #dde6e0; line-height: 1.4; }
    .site-nav-in { max-width: 1240px; margin: 0 auto; padding: 12px clamp(16px, 4vw, 32px); display: flex; align-items: center; gap: 8px 28px; }
    .site-brand { display: inline-flex; align-items: center; gap: 12px; margin-right: auto; color: #063d20; font: 700 1.25rem Montserrat, sans-serif; text-decoration: none; }
    .site-brand:hover { color: #063d20; }
    .site-brand img { width: 46px; height: 46px; border-radius: 11px; background: #fff; }
    .site-links { display: flex; align-items: center; gap: 6px 26px; }
    .site-links a { color: #34433a; font-weight: 500; text-decoration: none; padding: 10px 0; border-bottom: 2px solid transparent; }
    .site-links a:hover { color: #0b5a2f; }
    .site-links a[aria-current] { color: #0b5a2f; border-color: #8ed60a; }
    .site-links .site-cta { background: #0b5a2f; color: #fff; padding: 11px 22px; border: 0; border-radius: 10px; font-weight: 600; }
    .site-links .site-cta:hover { background: #063d20; color: #fff; }
    .site-toggle { display: none; width: 46px; height: 46px; border: 1px solid #a9b8af; border-radius: 10px; background: #fff; color: #063d20; font-size: 1.15rem; }
    .site-nav :focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    @media (max-width: 991px) {
        .site-nav-in { flex-wrap: wrap; }
        .site-toggle { display: inline-grid; place-items: center; }
        .site-links { display: none; flex-basis: 100%; flex-direction: column; align-items: stretch; padding: 8px 0 10px; }
        .site-links.open { display: flex; }
        .site-links a[aria-current] { border-color: transparent; }
        .site-links .site-cta { text-align: center; }
    }
</style>
@endpush

<nav class="site-nav" aria-label="{{ __('main_menu') }}">
    <div class="site-nav-in">
        <a class="site-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png?v=2') }}" alt="">ADI-digital</a>
        <button type="button" class="site-toggle" id="site-toggle" aria-controls="site-links" aria-expanded="false" aria-label="{{ __('main_menu') }}"><i class="fas fa-bars" aria-hidden="true"></i></button>
        <div class="site-links" id="site-links">
            @foreach (['/' => __('home'), 'services' => __('services')] as $path => $label)
                <a href="{{ url($path) }}" @if (request()->is($path)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            @php $otherLocale = app()->getLocale() === 'fr' ? 'en' : 'fr'; @endphp
            <a href="{{ url("/lang/{$otherLocale}") }}" lang="{{ $otherLocale }}" hreflang="{{ $otherLocale }}">{{ $otherLocale === 'en' ? 'English' : 'Français' }}</a>
            <a class="site-cta" href="{{ auth()->check() ? url('/dashboard') : route('login') }}">{{ auth()->check() ? __('dashboard') : __('login') }}</a>
        </div>
    </div>
</nav>

@push('scripts')
<script>
    document.getElementById('site-toggle').addEventListener('click', function () {
        this.setAttribute('aria-expanded', document.getElementById('site-links').classList.toggle('open'));
    });
</script>
@endpush
