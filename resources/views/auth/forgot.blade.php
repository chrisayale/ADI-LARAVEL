@extends('layouts.guest')

@section('title', __('fp_title') . ' - ADI-digital')

@include('auth.styles')

@push('styles')
<style>
    .fp { max-width: 520px; min-height: 100vh; margin: 0 auto; display: flex; flex-direction: column; padding: clamp(20px, 3vw, 40px) 16px; }
    .lg.fp-page { display: block; }
    .fp .lg-box { margin: auto; }
    .fp .lg-box .lg-brand { display: inline-flex; }
    .fp-code input { letter-spacing: .4em; font-size: 1.35rem; font-variant-numeric: tabular-nums; }
    .fp-accounts { list-style: none; margin: 18px 0 0; padding: 0; display: grid; gap: 12px; }
    .fp-accounts a { display: block; padding: 14px 18px; border: 1px solid var(--line); border-radius: 10px; color: #17231c; text-decoration: none; overflow-wrap: anywhere; }
    .fp-accounts a:hover { border-color: var(--green); background: #f4f9ea; }
    .fp-accounts span { display: block; color: var(--muted); font-size: .95rem; }
    .fp-again { border: 0; background: none; padding: 10px 0; color: var(--green); font-weight: 600; }
    .fp-again:hover { text-decoration: underline; text-underline-offset: 4px; }
</style>
@endpush

@section('content')
<main class="lg fp-page"><div class="fp">
    <div class="lg-top"><a href="{{ route('login') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('login') }}</a></div>

    <div class="lg-box">
        <a class="lg-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png?v=2') }}" alt="">ADI-digital</a>

        @if (session('error'))
            <p class="lg-ok bad" role="alert">{{ session('error') }}</p>
        @endif

        @if ($step === 'phone')
            <h1>{{ __('fp_title') }}</h1>
            <p class="lg-intro">{{ __('fp_intro') }}</p>
            <form method="POST" action="{{ route('forgot.send') }}">
                @csrf
                <div class="lg-field">
                    <label for="phone">{{ __('fp_phone') }}</label>
                    <div class="lg-input"><i class="fab fa-whatsapp" aria-hidden="true"></i>
                        <input type="tel" name="phone" id="phone" maxlength="30" value="{{ old('phone') }}" autocomplete="tel" required autofocus aria-describedby="phone-help" @error('phone') aria-invalid="true" @enderror></div>
                    <div id="phone-help">@error('phone') <p class="lg-error" role="alert">{{ $message }}</p> @else <p class="lg-help" style="margin-top: 7px">{{ __('fp_phone_hint') }}</p> @enderror</div>
                </div>
                <button type="submit" class="lg-send">{{ __('fp_send') }}</button>
            </form>
            <p class="lg-help">{{ __('fp_first') }} @if ($adi = \App\Services\WhatsApp\Contacts::link()) <a href="{{ $adi }}" target="_blank" rel="noopener">{{ __('fp_first_link') }}</a> @endif</p>
            <p class="lg-help">{{ __('fp_staff') }}</p>
        @elseif ($step === 'code')
            <h1>{{ __('fp_code_title') }}</h1>
            <p class="lg-intro">{{ __('fp_code_intro', ['phone' => $phone]) }}</p>
            <form method="POST" action="{{ route('forgot.verify') }}">
                @csrf
                <div class="lg-field">
                    <label for="code">{{ __('fp_code') }}</label>
                    <div class="lg-input fp-code"><i class="fas fa-key" aria-hidden="true"></i>
                        <input type="text" name="code" id="code" inputmode="numeric" maxlength="7" autocomplete="one-time-code" required autofocus @error('code') aria-invalid="true" aria-describedby="code-error" @enderror></div>
                    @error('code') <p class="lg-error" id="code-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="lg-send">{{ __('fp_check') }}</button>
            </form>
            <p class="lg-help">{{ __('fp_nothing') }}</p>
        @elseif (! $member)
            <h1>{{ __('fp_which') }}</h1>
            <ul class="fp-accounts">
                @foreach ($members as $item)
                    <li><a href="{{ route('forgot.show', ['account' => $item->id]) }}"><strong>{{ $item->name }}</strong><span>{{ $item->sacco->name }} · {{ $item->membership_number }}</span></a></li>
                @endforeach
            </ul>
        @else
            <h1>{{ __('fp_secret_title') }}</h1>
            <p class="lg-intro">{{ __('fp_for', ['name' => $member->name, 'sacco' => $member->sacco->name]) }}</p>
            <form method="POST" action="{{ route('forgot.change') }}">
                @csrf
                <input type="hidden" name="account" value="{{ $member->id }}">
                @foreach (['secret' => __($member->pin_code ? 'fp_new_pin' : 'fp_new_password'), 'secret_confirmation' => __('fp_again')] as $name => $label)
                    <div class="lg-field">
                        <label for="{{ $name }}">{{ $label }}</label>
                        <div class="lg-input"><i class="fas fa-lock" aria-hidden="true"></i>
                            <input type="password" name="{{ $name }}" id="{{ $name }}" @if ($member->pin_code) inputmode="numeric" maxlength="4" @else maxlength="72" @endif autocomplete="new-password" required @if ($loop->first) autofocus @endif
                                @error('secret') aria-invalid="true" aria-describedby="secret-error" @enderror></div>
                    </div>
                @endforeach
                @error('secret') <p class="lg-error" id="secret-error" role="alert">{{ $message }}</p> @enderror
                <button type="submit" class="lg-send">{{ __('fp_save') }}</button>
            </form>
        @endif

        @if ($step !== 'phone')
            <form method="POST" action="{{ route('forgot.restart') }}">@csrf<button type="submit" class="fp-again">{{ __('fp_restart') }}</button></form>
        @endif
    </div>
</div></main>
@endsection
