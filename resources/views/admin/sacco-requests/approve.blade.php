@extends('layouts.app')

@section('title', __('rv_approve') . ' - ' . $requestSacco->name)

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.group-styles')
@include('partials.detail-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('rv_approve') }}</h1>
            <p>{{ $requestSacco->name }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('admin.request-sacco.show', $requestSacco) }}">{{ __('rv_back') }}</a>
    </div>

    @include('admin.sacco-requests.same-name')

    <form class="fm" method="POST" action="{{ route('admin.request-sacco.storeApproval', $requestSacco) }}">
        @csrf
        <div>
            @include($requestSacco->isIncomplete() ? 'admin.sacco-requests.complete' : 'admin.sacco-requests.summary')
            @include('partials.services-choice', ['services' => \App\Models\Sacco::SERVICES, 'current' => $requestSacco->services ?: ($requestSacco->requested_from ? [] : \App\Models\Sacco::FORMER_SERVICES)])
            <section class="sd-box">
                <h2>{{ __('rv_gps_title') }}</h2>
                <p class="fm-intro">{{ __('rv_gps_intro') }}</p>
                <div class="fm-grid">
                    @foreach (['latitude' => ['-1.6585', 90], 'longitude' => ['29.2205', 180]] as $name => [$example, $limit])
                        <div>
                            <label for="{{ $name }}">{{ __("rv_{$name}") }}</label>
                            <input class="fm-input" type="number" step="any" min="-{{ $limit }}" max="{{ $limit }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" placeholder="{{ $example }}" @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                            @error($name)<p class="fm-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
            <div class="fm-send">
                <button class="sd-btn" type="submit">{{ __('rv_approve_send') }}</button>
                <a class="sd-btn light" href="{{ route('admin.request-sacco.show', $requestSacco) }}">{{ __('cancel') }}</a>
            </div>
        </div>
        <aside class="sd-box fm-side">
            <h2>{{ __('sc_next') }}</h2>
            <ol><li>{{ __('sc_next_1') }}</li><li>{{ __('sc_next_2') }}</li><li>{{ __('sc_next_3') }}</li></ol>
        </aside>
    </form>
</div>
@endsection
