@extends('layouts.app')

@section('title', __('approved_loans') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('approved_loans') }}</h1>
            <p>{{ __('lo_approved_intro') }}</p>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('lo_to_pay_out') => $count,
        __('lo_cash') => [$amount, 'CDF'],
        __('lo_interest') => [$interest, 'CDF'],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.approved', 'periodLabel' => __('lo_approved_on')])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.approved', 'icon' => 'fa-circle-check', 'title' => __('lo_approved_none'), 'text' => __('lo_approved_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_loan') }}</th><th class="num">{{ __('lo_cash') }}</th><th class="num">{{ __('lo_payment') }}</th><th class="num">{{ __('lo_total_due') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr>
                            @include('admin.loans.partials.member')
                            <td data-label="{{ __('la_loan') }}"><div>
                                <span class="la-nw">{{ $loan->application_number }}</span>
                                <span class="la-sub">{{ $loan->approved_at?->format('d/m/Y') }}@if ($loan->approver) · {{ __('lo_by', ['name' => $loan->approver->name]) }}@endif</span>
                            </div></td>
                            <td data-label="{{ __('lo_cash') }}" class="num"><span class="money">{{ $money($loan->amount_approved) }} CDF</span></td>
                            <td data-label="{{ __('lo_payment') }}" class="num"><div>
                                <span class="money">{{ $money($loan->effective_periodic_payment) }} CDF</span>
                                <span class="la-sub">{{ __('lo_times', ['count' => $loan->repayments_count, 'period' => __($loan->repayment_frequency ?? 'monthly')]) }}</span>
                            </div></td>
                            <td data-label="{{ __('lo_total_due') }}" class="num"><div>
                                <span class="money">{{ $money($loan->repayments_sum) }} CDF</span>
                                <span class="la-sub">{{ $loan->interest_rate_label }}</span>
                            </div></td>
                            <td><div class="la-acts">
                                <form method="POST" action="{{ route('admin.loans.disburse', $loan) }}" onsubmit="return confirm(@js(__('la_disburse_sure', ['amount' => $money($loan->amount_approved), 'name' => $loan->user?->name])))">
                                    @csrf
                                    <button type="submit" class="sd-btn">{{ __('la_disburse') }}</button>
                                </form>
                                <a class="sd-btn light" href="{{ route('admin.loans.show', $loan) }}" aria-label="{{ __('open') }} {{ $loan->application_number }}">{{ __('open') }}</a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $loans])
        @endif
    </div>
</div>
@endsection
