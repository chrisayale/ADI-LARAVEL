@extends('layouts.guest')

@section('title', __('ma_title') . ' - ADI-digital')

@include('auth.styles')

@push('styles')
<style>
    .lg.ma-page { display: block; }
    .ma { max-width: 520px; min-height: 100vh; margin: 0 auto; display: flex; flex-direction: column; padding: clamp(20px, 3vw, 40px) 16px; }
    .ma .lg-box { margin: auto; }
    .ma .lg-box .lg-brand { display: inline-flex; }
    .ma ul { list-style: none; margin: 18px 0 0; padding: 0; display: grid; gap: 12px; }
    .ma li button { display: block; width: 100%; text-align: left; padding: 14px 18px; border: 1px solid var(--line); border-radius: 10px; background: #fff; color: #17231c; overflow-wrap: anywhere; }
    .ma li button:hover, .ma li button:focus-visible { border-color: var(--green); background: #f4f9ea; }
    .ma li span { display: block; color: var(--muted); font-size: .95rem; }
</style>
@endpush

@section('content')
<main class="lg ma-page"><div class="ma">
    <div class="lg-box">
        <span class="lg-brand"><img src="{{ asset('logo-small.png?v=2') }}" alt="">ADI-digital</span>
        <h1>{{ __('ma_title') }}</h1>
        <p class="lg-intro">{{ __('ma_intro') }}</p>
        <ul>
            @foreach ($accounts as $account)
                <li><form method="POST" action="{{ route('accounts.open', $account->id) }}">
                    @csrf
                    <button type="submit"><strong>{{ $account->sacco?->name ?? 'ADI-digital' }}</strong>
                        <span>{{ collect([$account->name, $account->roles->map(fn ($role) => __($role->name))->implode(', '), $account->membership_number])->filter()->implode(' · ') }}</span></button>
                </form></li>
            @endforeach
        </ul>
    </div>
</div></main>
@endsection
