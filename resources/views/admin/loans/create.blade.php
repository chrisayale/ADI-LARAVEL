@extends('layouts.app')

@section('title', __('new_loan_application') . ' - ADI-digital')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('new_loan_application') }}</h1>
            <p>{{ __('lf_intro') }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('admin.loans.applications') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('lf_back') }}</a>
    </div>

    @include('admin.loans.partials.request-form')
</div>
@endsection
