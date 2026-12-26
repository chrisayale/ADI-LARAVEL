@extends('layouts.guest')

@section('title', __('ac_title') . ' - ADI-digital')

@include('auth.styles')

@push('styles')
<style>
    .fp { max-width: 520px; min-height: 100vh; margin: 0 auto; display: flex; flex-direction: column; padding: clamp(20px, 3vw, 40px) 16px; }
    .lg.fp-page { display: block; }
    .fp .lg-box { margin: auto; }
    .fp .lg-box .lg-brand { display: inline-flex; }
</style>
@endpush

@section('content')
<main class="lg fp-page"><div class="fp">
    <div class="lg-top"><a href="{{ route('login') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('login') }}</a></div>

    <div class="lg-box">
        <a class="lg-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png?v=2') }}" alt="">ADI-digital</a>

        @if (! $user)
            <h1>{{ __('ac_expired') }}</h1>
            <p class="lg-intro">{{ __('ac_expired_text') }}</p>
        @else
            <h1>{{ __('ac_title') }}</h1>
            <p class="lg-intro">{{ __('fp_for', ['name' => $user->name, 'sacco' => $user->sacco?->name ?? 'ADI']) }}</p>
            <form method="POST" action="{{ $action }}">
                @csrf
                @foreach (['secret' => __($user->pin_code ? 'fp_new_pin' : 'fp_new_password'), 'secret_confirmation' => __('fp_again')] as $name => $label)
                    <div class="lg-field">
                        <label for="{{ $name }}">{{ $label }}</label>
                        <div class="lg-input"><i class="fas fa-lock" aria-hidden="true"></i>
                            <input type="password" name="{{ $name }}" id="{{ $name }}" @if ($user->pin_code) inputmode="numeric" maxlength="4" @else maxlength="72" @endif autocomplete="new-password" required @if ($loop->first) autofocus @endif
                                @error('secret') aria-invalid="true" aria-describedby="secret-error" @enderror></div>
                    </div>
                @endforeach
                @error('secret') <p class="lg-error" id="secret-error" role="alert">{{ $message }}</p> @enderror
                <button type="submit" class="lg-send">{{ __('fp_save') }}</button>
            </form>
        @endif
    </div>
</div></main>
@endsection
