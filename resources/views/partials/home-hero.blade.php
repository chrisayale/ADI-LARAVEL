{{-- Top of the home page. The figures in the preview are a labelled example. --}}
@push('styles')
<style>
    .hero { position: relative; overflow: hidden; background: #063d20; color: #fff; line-height: 1.5; }
    .hero * { min-width: 0; }
    .hero-in { position: relative; z-index: 1; max-width: 1240px; margin: 0 auto; padding: clamp(40px, 7vh, 84px) clamp(16px, 4vw, 32px) clamp(130px, 19vw, 230px);
        display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 48px clamp(32px, 5vw, 80px); align-items: center; }
    .hero h1 { margin: 0 0 18px; font-size: clamp(2.1rem, 4.1vw, 3.4rem); line-height: 1.1; text-wrap: balance; }
    .hero-lead { margin: 0 0 30px; max-width: 48ch; font-size: 1.12rem; color: #d5e6db; }
    .hero-go { display: flex; flex-wrap: wrap; gap: 14px; }
    .hero-go a { min-height: 54px; padding: 13px 26px; border-radius: 10px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .hero-main { background: #ffd21a; color: #063d20; }
    .hero-main:hover { background: #ffe066; color: #063d20; }
    .hero-alt { border: 1px solid #8fb49d; color: #fff; }
    .hero-alt:hover { background: #0b5a2f; color: #fff; }
    .hero a:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .hero-facts { list-style: none; margin: 34px 0 0; padding: 0; display: grid; gap: 12px; }
    .hero-facts li { display: flex; gap: 12px; align-items: baseline; }
    .hero-facts i { flex: 0 0 18px; color: #8ed60a; }
    .hero-wave { position: absolute; inset: auto 0 -1px; width: 100%; height: clamp(110px, 17vw, 210px); }

    .app { position: relative; margin: 0; color: #17231c; }
    .app-win { background: #fff; border-radius: 18px; padding: clamp(18px, 2.4vw, 28px); box-shadow: 0 24px 50px rgba(0, 0, 0, .28); }
    .app-top { display: flex; align-items: center; gap: 12px; }
    .app-top > span { width: 44px; height: 44px; flex: none; border-radius: 50%; display: grid; place-items: center; background: #e6f3d0; color: #0b5a2f; font-weight: 700; }
    .app-top strong, .app-top small { display: block; }
    .app small { color: #55635b; font-size: .86rem; }
    .app-top em { margin-left: auto; font-style: normal; font-size: .84rem; color: #55635b; border: 1px solid #c3d0c8; border-radius: 6px; padding: 2px 9px; }
    .app-two { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 20px 0; }
    .app-two div { border-radius: 12px; padding: 15px 16px; background: #0b5a2f; color: #fff; }
    .app-two div + div { background: #eff6e4; color: #17231c; }
    .app-two small { display: block; }
    .app-two div:first-child small { color: #d5e6db; }
    .app-two b { font: 700 clamp(1.1rem, 1.9vw, 1.5rem) Montserrat, sans-serif; white-space: nowrap; }
    .app-bar { height: 10px; margin: 9px 0 18px; border-radius: 5px; background: #dfe8e2; overflow: hidden; }
    .app-bar i { display: block; height: 100%; width: 66.7%; background: #6bbf0b; }
    .app-line { display: flex; justify-content: space-between; gap: 12px; font-weight: 500; }
    .app-line span + span { white-space: nowrap; }
    .app-rows { list-style: none; margin: 0; padding: 0; }
    .app-rows li { display: grid; grid-template-columns: 26px 1fr auto; gap: 10px; align-items: center; padding: 11px 0; border-top: 1px solid #e3eae6; }
    .app-rows i { color: #3f9a0c; }
    .app-rows .next i { color: #b98900; }
    .app-rows b { font-weight: 600; white-space: nowrap; }
    .app-toast { position: absolute; right: -14px; bottom: -44px; display: flex; align-items: center; gap: 12px; padding: 13px 18px; border-radius: 12px; background: #ffd21a; color: #063d20; box-shadow: 0 12px 26px rgba(0, 0, 0, .25); }
    .app-toast i { font-size: 1.35rem; }
    .app-toast strong, .app-toast span { display: block; }
    .app-toast span { font-size: .9rem; }

    @media (max-width: 991px) {
        .hero-in { grid-template-columns: 1fr; }
        .app { max-width: 560px; width: 100%; }
        .app-toast { right: 12px; }
    }
    @media (max-width: 480px) {
        .hero-go a { width: 100%; }
        .app-two { gap: 10px; }
        .app-line { font-size: .88rem; }
        .app-toast { bottom: -56px; }
        .app-two div { padding: 12px; }
    }
</style>
@endpush

<div class="hero">
    <svg class="hero-wave" viewBox="0 0 1440 210" preserveAspectRatio="none" aria-hidden="true">
        <path fill="#0b5a2f" d="M0 40C300 150 900 190 1440 0v210H0z"/>
        <path fill="#4fae12" d="M0 92c360 100 900 110 1440-44v162H0z"/>
        <path fill="#8ed60a" d="M0 122c380 90 920 84 1440-46v134H0z"/>
        <path fill="#f8f9fa" d="M0 146c400 80 940 64 1440-46v110H0z"/>
    </svg>
    <div class="hero-in">
        <div>
            <h1>{{ __('hero_title') }}</h1>
            <p class="hero-lead">{{ __('hero_lead') }}</p>
            <div class="hero-go">
                <a class="hero-main" href="{{ route('request-sacco.create') }}">{{ __('hero_create') }}</a>
                <a class="hero-alt" href="#features">{{ __('see_how_it_works') }}</a>
            </div>
            <ul class="hero-facts">
                @foreach (['hero_fact_penalties', 'hero_fact_roles', 'hero_fact_private'] as $fact)
                    <li><i class="fas fa-check" aria-hidden="true"></i>{{ __($fact) }}</li>
                @endforeach
            </ul>
        </div>

        <figure class="app" role="img" aria-label="{{ __('hero_preview') }}">
            <div class="app-win" aria-hidden="true">
                <div class="app-top"><span>AM</span><div><strong>Amina M.</strong><small>{{ __('hero_member') }}</small></div><em>{{ __('hero_example') }}</em></div>
                <div class="app-two">
                    <div><small>{{ __('hero_savings') }}</small><b>185 000 FC</b></div>
                    <div><small>{{ __('hero_remaining') }}</small><b>130 000 FC</b></div>
                </div>
                <div class="app-line"><span>{{ __('hero_loan') }}</span><span>260 000 / 390 000 FC</span></div>
                <div class="app-bar"><i></i></div>
                <ul class="app-rows">
                    @foreach ([1, 2, 3] as $number)
                        <li @class(['next' => $number === 3])>
                            <i class="fas {{ $number === 3 ? 'fa-clock' : 'fa-circle-check' }}"></i>
                            <div>{{ __('hero_installment', ['number' => $number]) }} <small>{{ $number === 3 ? __('hero_due') : __('hero_paid') }}</small></div>
                            <b>130 000 FC</b>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="app-toast" aria-hidden="true"><i class="fas fa-mobile-screen"></i><div><strong>{{ __('hero_received') }}</strong><span>130 000 FC, Mobile Money</span></div></div>
        </figure>
    </div>
</div>
