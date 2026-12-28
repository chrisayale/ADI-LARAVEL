@extends('layouts.app')

@section('title', __('mb_ask') . ' - ADI-digital')

@push('styles')
<style>.mb-note { margin: 0 0 24px; padding: 16px 20px; border: 1px solid #e0bd2c; border-radius: 12px; background: #fffbe6; } .mb-note a { color: var(--green); font-weight: 600; }</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('mb_ask') }}</h1><p>{{ __('lf_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('member.loans.applications') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('my_applications') }}</a>
    </div>

    @if ($started)<p class="mb-note">{{ __('mb_started', ['number' => $started->application_number]) }}</p>
    @elseif ($open)<p class="mb-note">{{ trans_choice('mb_open', $open, ['count' => $open]) }} <a href="{{ route('member.loans.applications', ['status' => 'waiting']) }}">{{ __('mb_open_see') }}</a></p>@endif

    @include('admin.loans.partials.request-form', ['own' => true])
</div>
@endsection
