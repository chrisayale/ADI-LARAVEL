{{-- Shared styles, contact block and footer of the public pages --}}
@push('styles')
<style>
    .pub { --green: #0b5a2f; --deep: #063d20; --muted: #55635b; line-height: 1.55; color: #17231c; }
    .pub * { min-width: 0; }
    .pub-in { max-width: 1240px; margin: 0 auto; padding: clamp(52px, 8vw, 96px) clamp(16px, 4vw, 32px); }
    .pub h2 { margin: 0 0 10px; font-size: clamp(1.7rem, 3.2vw, 2.4rem); line-height: 1.15; text-wrap: balance; }
    .pub-lead { margin: 0 0 42px; max-width: 60ch; font-size: 1.08rem; color: var(--muted); }
    .pub-pale { background: #f8f9fa; }
    .pub-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 38px 44px; list-style: none; margin: 0; padding: 0; }
    .pub-grid i { width: 52px; height: 52px; margin-bottom: 16px; border-radius: 14px; display: grid; place-items: center; background: #e6f3d0; color: var(--green); font-size: 1.25rem; }
    .pub h3 { margin: 0 0 6px; font-size: 1.18rem; }
    .pub-grid p { margin: 0; color: var(--muted); }
    .pub-faq { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr); gap: 24px 64px; }
    .pub details { border-top: 1px solid #c9d5cd; }
    .pub details:last-child { border-bottom: 1px solid #c9d5cd; }
    .pub summary { display: flex; justify-content: space-between; gap: 16px; padding: 18px 0; cursor: pointer; font-weight: 600; font-size: 1.06rem; list-style: none; }
    .pub summary::-webkit-details-marker { display: none; }
    .pub summary::after { content: '+'; font-size: 1.5rem; line-height: 1; color: var(--green); }
    .pub details[open] summary::after { content: '\2212'; }
    .pub details p { margin: 0 0 20px; max-width: 64ch; color: var(--muted); }
    .pub-roles { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; }
    .pub-roles > div { padding: clamp(22px, 3vw, 34px); border-radius: 16px; background: #eff6e4; }
    .pub-roles > div:first-child { background: var(--green); color: #fff; }
    .pub-roles ul { list-style: none; margin: 14px 0 0; padding: 0; display: grid; gap: 10px; }
    .pub-roles li { display: flex; gap: 12px; align-items: baseline; }
    .pub-roles li i { flex: 0 0 18px; color: #3f9a0c; }
    .pub-roles > div:first-child li i { color: #8ed60a; }

    .pub-head { background: var(--deep); color: #fff; position: relative; overflow: hidden; }
    .pub-head .pub-in { position: relative; z-index: 1; padding-bottom: clamp(110px, 14vw, 170px); }
    .pub-head h1 { margin: 0 0 14px; font-size: clamp(2.1rem, 4.4vw, 3.3rem); line-height: 1.1; max-width: 18ch; }
    .pub-head p { margin: 0; max-width: 54ch; font-size: 1.12rem; color: #d5e6db; }
    .pub-head svg { position: absolute; inset: auto 0 -1px; width: 100%; height: clamp(80px, 11vw, 140px); }

    .pub-go { background: var(--green); color: #fff; }
    .pub-go .pub-in { padding-block: clamp(44px, 6vw, 72px); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 24px; }
    .pub-go p { margin: 0; color: #d5e6db; max-width: 52ch; }
    .pub-go a { min-height: 54px; padding: 14px 28px; border-radius: 10px; background: #ffd21a; color: var(--deep); font-weight: 600; text-decoration: none; }
    .pub-go a:hover { background: #ffe066; }

    .pub-foot { background: var(--deep); color: #d5e6db; }
    .pub-foot .pub-in { padding-block: 56px 28px; display: grid; grid-template-columns: 1.4fr 1fr 1.4fr; gap: 36px 48px; }
    .pub-foot strong { display: block; margin-bottom: 12px; color: #fff; font: 700 1.05rem Montserrat, sans-serif; }
    .pub-foot p { margin: 0; max-width: 40ch; }
    .pub-foot ul, .pub-foot address { list-style: none; margin: 0; padding: 0; display: grid; gap: 4px; font-style: normal; }
    .pub-foot a { display: inline-block; padding: 6px 0; color: #fff; text-decoration: none; overflow-wrap: anywhere; }
    .pub-foot a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .pub-foot small { grid-column: 1 / -1; padding-top: 22px; border-top: 1px solid #2b6343; font-size: .9rem; }
    .pub :focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }

    @media (max-width: 900px) {
        .pub-grid { grid-template-columns: 1fr 1fr; }
        .pub-faq, .pub-roles { grid-template-columns: 1fr; }
        .pub-foot .pub-in { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 600px) { .pub-grid, .pub-foot .pub-in { grid-template-columns: 1fr; } }
</style>
@endpush

<div class="pub pub-go">
    <div class="pub-in">
        <div><h2>{{ __('pub_go_title') }}</h2><p>{{ __('pub_go_text') }}</p></div>
        <a href="{{ route('request-sacco.create') }}">{{ __('hero_create') }}</a>
    </div>
</div>

<footer class="pub pub-foot" id="contact">
    <div class="pub-in">
        <div><strong>ADI-digital</strong><p>{{ __('pub_about') }}</p></div>
        <div>
            <strong>{{ __('quick_links') }}</strong>
            <ul>
                <li><a href="{{ url('/') }}">{{ __('home') }}</a></li>
                <li><a href="{{ route('services') }}">{{ __('services') }}</a></li>
                <li><a href="{{ route('login') }}">{{ __('login') }}</a></li>
            </ul>
        </div>
        <div>
            <strong>{{ __('pub_contact') }}</strong>
            <address>
                <span>{{ config('contact.name') }}</span>
                <span>{{ config('contact.address') }}</span>
                <span><a href="tel:{{ str_replace(' ', '', config('contact.phone')) }}">{{ config('contact.phone') }}</a></span>
                <span><a href="mailto:{{ config('contact.email') }}">{{ config('contact.email') }}</a></span>
            </address>
        </div>
        <small>&copy; {{ date('Y') }} ADI-digital</small>
    </div>
</footer>
