@extends('layouts.app')

@section('title', __('ph_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@php
    $office = ($area ?? 'admin') === 'admin'; // or the payments recorded by one treasurer
    $list = $office ? 'admin.payments.history' : 'treasurer.repayments.index';
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('ph_title') }}</h1><p>{{ __($office ? 'ph_intro' : 'tz_history_intro') }}</p></div>
        <a class="sd-btn" href="{{ route($office ? 'admin.payments.collect' : 'treasurer.repayments.collect') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('ph_new') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('sv_today') => [$today, 'CDF'],
        __('sv_month') => [$month, 'CDF'],
        __('ph_sum') => [$sum, 'CDF'],
        __('ph_count') => $transactions->total(),
    ]])

    <div class="sd-box" id="list" style="scroll-margin-top: 110px">
        @include('admin.loans.partials.filter', ['action' => $list, 'hint' => __('ph_hint'), 'anchor' => '#list', 'dates' => ['date_from' => $from, 'date_to' => $to],
            'hidden' => array_filter(['payment_method' => $method !== 'all' ? $method : null, 'user_id' => $userId])])
        @include('admin.loans.partials.tabs', ['action' => $list, 'param' => 'payment_method', 'current' => $method, 'anchor' => '#list', 'tabsLabel' => __('payment_method'),
            'keep' => array_filter(['search' => $search, 'date_from' => $from, 'date_to' => $to, 'user_id' => $userId]),
            'tabs' => ['all' => [__('ph_all'), $counts->sum()]] + collect($methods)->filter(fn ($name) => ($counts[$name] ?? 0) || $name === $method)->mapWithKeys(fn ($name) => [$name => [__($name), $counts[$name] ?? 0]])->all()])
        @if ($transactions->isEmpty())
            @include('admin.loans.partials.empty', ['action' => $list, 'icon' => 'fa-receipt', 'title' => __('ph_none'), 'text' => __('ph_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('ph_loan') }}</th><th>{{ __('ph_method') }}</th>@if ($office)<th>{{ __('ph_by') }}</th>@endif<th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($transactions as $payment)
                        @php $loan = $payment->loanRepayment?->loanApplication; @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div>@if ($office)<a href="{{ route('admin.users.show', $payment->user_id) }}">{{ $payment->user?->name ?? __('ad_deleted') }}</a>@else<strong>{{ $payment->user?->name ?? __('ad_deleted') }}</strong>@endif<span class="la-sub">{{ $payment->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('ph_paid') }}" class="num"><div><strong class="money">{{ $money($payment->amount) }} CDF</strong>@if ($payment->status !== 'completed')<span class="la-sub la-warn">{{ translate_status($payment->status) }}</span>@endif</div></td>
                            <td data-label="{{ __('ph_when') }}"><div class="la-nw">{{ $payment->payment_date->format('d/m/Y') }}<span class="la-sub">{{ $payment->created_at?->format('H:i') }}</span></div></td>
                            <td data-label="{{ __('ph_loan') }}">@if ($loan)<div><a href="{{ route($office ? 'admin.loans.show' : 'treasurer.repayments.loan-repayments', $loan) }}">{{ $loan->application_number ?? $loan->id }}</a><span class="la-sub">{{ __('ph_number', ['number' => $payment->loanRepayment->installment_number]) }}</span></div>@else - @endif</td>
                            <td data-label="{{ __('ph_method') }}"><div>{{ __($payment->payment_method) }}<span class="la-sub">{{ $payment->reference_number }}</span></div></td>
                            @if ($office)<td data-label="{{ __('ph_by') }}">{{ $payment->recorder?->name ?? '-' }}</td>@endif
                            <td><div class="la-acts"><a class="sd-btn light" href="{{ route($office ? 'admin.payments.receipt' : 'treasurer.repayments.receipt', $payment) }}" aria-label="{{ __('receipt') }} {{ $payment->receipt_number }}"><i class="fas fa-receipt" aria-hidden="true"></i>{{ __('receipt') }}</a></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $transactions])
        @endif
    </div>
</div>
@endsection
