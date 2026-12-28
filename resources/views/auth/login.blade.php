@extends('layouts.guest')

@section('title', __('login') . ' - ADI-digital')

@php $otherLocale = app()->getLocale() === 'fr' ? 'en' : 'fr'; @endphp

@include('auth.styles')

@section('content')
<main class="lg">
    <div class="lg-side">
        <div class="lg-side-in">
            <a class="lg-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png?v=2') }}" alt="">ADI-digital</a>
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
            <a class="lg-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png?v=2') }}" alt="">ADI-digital</a>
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

            @if (\App\Services\WhatsApp\Gateway::enabled())
                <p class="lg-new"><a href="{{ route('forgot.show') }}">{{ __('fp_link') }}</a></p>
            @else
                <p class="lg-help">{{ __('lg_forgot') }}</p>
            @endif
            <p class="lg-new">{{ __('lg_no_sacco') }}<br><a href="{{ route('request-sacco.create') }}">{{ __('hero_create') }}</a></p>
            <p class="lg-new" data-install-box><button type="button" class="lg-install" data-install><i class="fas fa-mobile-screen" aria-hidden="true"></i>{{ __('ap_install') }}</button></p>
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
