@extends('layouts.guest')

@section('title', __('login') . ' - ADI-digital')

@php $otherLocale = app()->getLocale() === 'fr' ? 'en' : 'fr'; @endphp

@push('styles')
<style>
    .lg { --green: #0b5a2f; --deep: #063d20; --lime: #8ed60a; --line: #a9b8af; --muted: #55635b; --bad: #b42318;
        display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); min-height: 100vh; line-height: 1.5; color: #17231c; background: #fff; }
    .lg * { min-width: 0; }
    .lg a:focus-visible, .lg button:focus-visible, .lg input[type=checkbox]:focus-visible { outline: 3px solid var(--lime); outline-offset: 3px; }

    .lg-side { position: relative; overflow: hidden; background: var(--deep); color: #fff; }
    .lg-side-in { position: relative; z-index: 1; min-height: 100%; max-width: 640px; margin-left: auto; padding: clamp(28px, 4vw, 56px); padding-bottom: 210px; display: flex; flex-direction: column; }
    .lg-brand { display: inline-flex; align-items: center; gap: 12px; align-self: flex-start; color: #fff; font: 700 1.25rem Montserrat, sans-serif; text-decoration: none; }
    .lg-brand:hover { color: #fff; }
    .lg-brand img { width: 50px; height: 50px; border-radius: 12px; background: #fff; }
    .lg-text { margin: auto 0; padding-top: 40px; }
    .lg-text h2 { margin: 0 0 32px; font-size: clamp(1.9rem, 3vw, 2.7rem); line-height: 1.13; text-wrap: balance; }
    .lg-roles { list-style: none; margin: 0; padding: 0; display: grid; gap: 20px; }
    .lg-roles li { display: grid; grid-template-columns: 46px 1fr; gap: 16px; align-items: center; }
    .lg-roles i { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center; background: var(--green); color: #c5f06a; font-size: 1.1rem; }
    .lg-roles strong, .lg-roles span { display: block; }
    .lg-roles span { color: #d5e6db; font-size: .96rem; }
    .lg-side svg { position: absolute; inset: auto 0 -1px; width: 100%; height: 180px; }

    .lg-main { display: flex; flex-direction: column; padding: clamp(20px, 3vw, 40px) clamp(16px, 5vw, 64px); }
    .lg-top { display: flex; justify-content: space-between; gap: 16px; }
    .lg-top a { display: inline-flex; align-items: center; gap: 9px; min-height: 44px; color: var(--green); font-weight: 500; text-decoration: none; }
    .lg-top a:hover, .lg-new a:hover { text-decoration: underline; text-underline-offset: 4px; }
    .lg-box { width: 100%; max-width: 440px; margin: auto; padding: 32px 0; }
    .lg-box .lg-brand { display: none; color: var(--deep); margin-bottom: 28px; }
    .lg h1 { margin: 0 0 6px; font-size: clamp(1.75rem, 3vw, 2.2rem); }
    .lg-intro { margin: 0 0 30px; color: var(--muted); }
    .lg-field { margin-bottom: 20px; }
    .lg-field label { display: block; margin-bottom: 7px; font-weight: 500; }
    .lg-input { position: relative; }
    .lg-input > i { position: absolute; left: 17px; top: 50%; transform: translateY(-50%); color: var(--green); pointer-events: none; }
    .lg-input input { width: 100%; height: 54px; padding: 0 16px 0 48px; border: 1px solid var(--line); border-radius: 10px; background: #fff; color: #17231c; font-size: 1rem; }
    .lg-input input[name=password] { padding-right: 58px; }
    .lg-input input:focus { outline: 3px solid rgba(142, 214, 10, .45); border-color: var(--green); }
    .lg-input input:-webkit-autofill { -webkit-box-shadow: 0 0 0 40px #f4f9ea inset; -webkit-text-fill-color: #17231c; }
    .lg-input input[aria-invalid=true] { border-color: var(--bad); }
    .lg-eye { position: absolute; right: 5px; top: 5px; width: 44px; height: 44px; border: 0; border-radius: 8px; background: none; color: var(--muted); }
    .lg-eye:hover { color: var(--green); }
    .lg-error { margin: 7px 0 0; color: var(--bad); font-size: .93rem; }
    .lg-ok { margin: 0 0 22px; padding: 13px 16px; border-radius: 10px; background: #eaf5d8; color: var(--deep); }
    .lg-ok.bad { background: #fdecea; color: #8a1c12; }
    .lg-remember { display: inline-flex; align-items: center; gap: 11px; min-height: 44px; cursor: pointer; }
    .lg-remember input { width: 20px; height: 20px; accent-color: var(--green); }
    .lg-send { width: 100%; min-height: 54px; margin-top: 14px; border: 0; border-radius: 10px; background: var(--green); color: #fff; font-weight: 600; font-size: 1.03rem; }
    .lg-send:hover { background: var(--deep); }
    .lg-send:disabled { opacity: .75; }
    .lg-help { margin: 18px 0 0; color: var(--muted); font-size: .95rem; }
    .lg-new { margin: 28px 0 0; padding-top: 22px; border-top: 1px solid #dde6e0; }
    .lg-new a { color: var(--green); font-weight: 600; text-decoration: none; display: inline-block; padding: 8px 0; }

    @media (max-width: 900px) {
        .lg { grid-template-columns: 1fr; }
        .lg-side { display: none; }
        .lg-box { margin: 0 auto; }
        .lg-box .lg-brand { display: inline-flex; }
    }
</style>
@endpush

@section('content')
<main class="lg">
    <div class="lg-side">
        <div class="lg-side-in">
            <a class="lg-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png') }}" alt="">ADI-digital</a>
            <div class="lg-text">
                <h2>{{ __('lg_side_title') }}</h2>
                <ul class="lg-roles">
                    @foreach (['member' => 'fa-piggy-bank', 'collector' => 'fa-map-location-dot', 'treasurer' => 'fa-cash-register', 'admin' => 'fa-chart-column'] as $role => $icon)
                        <li><i class="fas {{ $icon }}" aria-hidden="true"></i><div><strong>{{ __("pub_role_{$role}") }}</strong><span>{{ __("lg_{$role}") }}</span></div></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <svg viewBox="0 0 720 180" preserveAspectRatio="none" aria-hidden="true">
            <path fill="#0b5a2f" d="M0 20c180 110 460 130 720-10v170H0z"/>
            <path fill="#4fae12" d="M0 66c200 90 470 90 720-26v140H0z"/>
            <path fill="#8ed60a" d="M0 100c200 80 480 72 720-30v110H0z"/>
        </svg>
    </div>

    <div class="lg-main">
        <div class="lg-top">
            <a href="{{ url('/') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('home') }}</a>
            <a href="{{ url("/lang/{$otherLocale}") }}" lang="{{ $otherLocale }}" hreflang="{{ $otherLocale }}">{{ $otherLocale === 'en' ? 'English' : 'Français' }}</a>
        </div>

        <div class="lg-box">
            <a class="lg-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png') }}" alt="">ADI-digital</a>
            <h1>{{ __('lg_title') }}</h1>
            <p class="lg-intro">{{ __('lg_intro') }}</p>

            @if (session('status') || session('success'))
                <p class="lg-ok" role="status">{{ session('status') ?? session('success') }}</p>
            @endif

            @if (session('error'))
                <p class="lg-ok bad" role="alert">{{ session('error') }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}" id="login-form">
                @csrf
                <div class="lg-field">
                    <label for="email">{{ __('lg_login') }}</label>
                    <div class="lg-input">
                        <i class="fas fa-user" aria-hidden="true"></i>
                        <input type="text" name="email" id="email" maxlength="255" autocapitalize="none" spellcheck="false" value="{{ old('email') }}" autocomplete="username" required autofocus
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    </div>
                    @error('email') <p class="lg-error" id="email-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <div class="lg-field">
                    <label for="password">{{ __('lg_secret') }}</label>
                    <div class="lg-input">
                        <i class="fas fa-lock" aria-hidden="true"></i>
                        <input type="password" name="password" id="password" autocomplete="current-password" required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="lg-eye" id="show-password" aria-pressed="false" aria-label="{{ __('lg_show_password') }}"><i class="fas fa-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password') <p class="lg-error" id="password-error" role="alert">{{ $message }}</p> @enderror
                </div>

                <label class="lg-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))>{{ __('remember_me') }}</label>
                <button type="submit" class="lg-send">{{ __('login') }}</button>
            </form>

            <p class="lg-help">{{ __('lg_forgot') }}</p>
            <p class="lg-new">{{ __('lg_no_sacco') }}<br><a href="{{ route('request-sacco.create') }}">{{ __('hero_create') }}</a></p>
        </div>
    </div>
</main>
@endsection

@push('scripts')
<script>
    document.getElementById('show-password').addEventListener('click', function () {
        const input = document.getElementById('password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        this.setAttribute('aria-pressed', show);
        this.firstElementChild.className = 'fas ' + (show ? 'fa-eye-slash' : 'fa-eye');
    });
    (function () {
        const button = document.querySelector('.lg-send');
        document.getElementById('login-form').addEventListener('submit', () => button.disabled = true);
        // Coming back with the browser's Back button must not leave it blocked
        window.addEventListener('pageshow', () => button.disabled = false);
    })();
</script>
@endpush
