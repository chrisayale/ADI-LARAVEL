@extends('layouts.app')

@section('title', __('ls_schedule') . ' ' . $loan->application_number . ' - ADI-digital')

@include('member.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('ls_schedule') }}</h1><p>{{ $loan->application_number }} · @include('member.partials.state')</p></div>
        <div class="sd-actions cp-buttons mb-noprint">
            @if ($loan->repayments->isNotEmpty())<button type="button" class="sd-btn" onclick="window.print()"><i class="fas fa-print" aria-hidden="true"></i>{{ __('print') }}</button>@endif
            <a class="sd-btn light" href="{{ route('member.loans.show', $loan) }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('mb_details') }}</a>
        </div>
    </div>

    @if ($loan->repayments->isEmpty())
        <section class="sd-box"><p class="sd-done">{{ __('mb_no_schedule') }}</p></section>
    @else
        @includeWhen($loan->status !== 'approved', 'admin.loans.partials.figures', ['figures' => [
            __('la_repaid') => [$sums['paid'], 'CDF', 'exact' => true],
            __('la_left') => [$sums['remaining'], 'CDF', 'exact' => true],
            __('penalties') => [$sums['penalties'], 'CDF', 'exact' => true],
            __('mb_due_today') => [$owed['due'], 'CDF', 'exact' => true],
        ]])
        <p @class(['mb-say', 'late' => $owed['late_days'] > 0]) style="margin-top: 0">@include('member.partials.message')</p>
        @include('admin.loans.partials.schedule', ['title' => __('mb_every_installment')])
    @endif
</div>
@endsection
