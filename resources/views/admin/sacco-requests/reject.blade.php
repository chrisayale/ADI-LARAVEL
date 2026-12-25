@extends('layouts.app')

@section('title', __('rv_reject') . ' - ' . $requestSacco->name)

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.detail-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('rv_reject') }}</h1>
            <p>{{ $requestSacco->name }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('admin.request-sacco.show', $requestSacco) }}">{{ __('rv_back') }}</a>
    </div>

    <form class="fm" method="POST" action="{{ route('admin.request-sacco.storeRejection', $requestSacco) }}">
        @csrf
        <div>
            @include('admin.sacco-requests.summary')
            <section class="sd-box">
                <h2><label for="rejection_reason" style="font: inherit">{{ __('rv_reason') }} <b aria-hidden="true">*</b></label></h2>
                <p class="fm-intro" id="reason-help">{{ __('rv_reason_help') }}</p>
                <textarea class="fm-input" id="rejection_reason" name="rejection_reason" rows="5" maxlength="1000" required aria-describedby="reason-help @error('rejection_reason') reason-error @enderror" @error('rejection_reason') aria-invalid="true" @enderror>{{ old('rejection_reason') }}</textarea>
                @error('rejection_reason')<p class="fm-error" id="reason-error">{{ $message }}</p>@enderror
            </section>
            <div class="fm-send">
                <button class="sd-btn danger" type="submit">{{ __('rv_reject_send') }}</button>
                <a class="sd-btn light" href="{{ route('admin.request-sacco.show', $requestSacco) }}">{{ __('cancel') }}</a>
            </div>
        </div>
        <aside class="sd-box fm-side">
            <h2>{{ __('sc_next') }}</h2>
            <ol><li>{{ __('rv_reject_1') }}</li><li>{{ __($requestSacco->requested_by ? 'rv_reject_told' : 'rv_reject_tell', ['phone' => $requestSacco->applicant_phone]) }}</li><li>{{ __('rv_reject_3') }}</li></ol>
        </aside>
    </form>
</div>
@endsection
