@extends('layouts.guest')

@section('title', 'ADI-digital - ' . __('hero_title'))

@section('content')
    @include('partials.site-nav')
    @include('partials.home-hero')

    <div class="pub pub-pale" id="features">
        <div class="pub-in">
            <h2>{{ __('pub_features_title') }}</h2>
            <p class="pub-lead">{{ __('pub_features_lead') }}</p>
            <ul class="pub-grid">
                @foreach (['savings' => 'fa-piggy-bank', 'loans' => 'fa-hand-holding-dollar', 'penalties' => 'fa-clock', 'collect' => 'fa-map-location-dot', 'reports' => 'fa-chart-column', 'card' => 'fa-qrcode'] as $feature => $icon)
                    <li><i class="fas {{ $icon }}" aria-hidden="true"></i><h3>{{ __("pub_{$feature}") }}</h3><p>{{ __("pub_{$feature}_text") }}</p></li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="pub" id="faq">
        <div class="pub-in pub-faq">
            <div><h2>{{ __('pub_faq_title') }}</h2><p class="pub-lead">{{ __('pub_faq_lead') }}</p></div>
            <div>
                @foreach (['create', 'loan', 'late', 'data'] as $question)
                    <details @if ($loop->first) open @endif><summary>{{ __("pub_faq_{$question}") }}</summary><p>{{ __("pub_faq_{$question}_text") }}</p></details>
                @endforeach
            </div>
        </div>
    </div>

    @include('partials.site-footer')
@endsection
