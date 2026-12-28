@extends('layouts.app')

@php
    $page = ['all' => 'sv', 'deposit' => 'sv_deposit', 'withdrawal' => 'sv_withdrawal'][$kind];
    $area ??= 'admin'; // or "treasurer": only what this person recorded
    $office = $area === 'admin';
    $action = "{$area}.savings." . ['all' => $office ? 'index' : 'transactions', 'deposit' => 'deposits', 'withdrawal' => 'withdrawals'][$kind];
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@section('title', __("{$page}_title") . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@push('styles')
<style>
    .sv-in, .sv-out { display: inline-flex; align-items: center; gap: 10px; white-space: nowrap; }
    .sv-in i, .sv-out i { width: 32px; height: 32px; border-radius: 9px; display: grid; place-items: center; background: #e6f3d0; color: var(--green); }
    .sv-out i { background: #e3edfb; color: #1d5fb4; }
    .sv-wait { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin: 0 0 24px; padding: 14px 20px; border-radius: 12px; background: #fff7dd; color: #6b5100; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __("{$page}_title") }}</h1><p>{{ $office ? __("{$page}_intro") : __("tz_{$kind}_intro") }}</p></div>
        <a class="sd-btn" href="{{ route("{$area}.savings.create", $kind === 'all' ? [] : ['type' => $kind]) }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('sv_add') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => collect($figures)->mapWithKeys(fn ($amount, $key) => [__(! $office && $key === 'sv_balance' ? 'tz_net' : $key) => [$amount, 'CDF']])->all() + ($office ? [__('sv_waiting') => $waiting] : [])])

    @if ($office && $waiting && $status !== 'pending')
        <div class="sv-wait"><span>{{ trans_choice('sv_wait_note', $waiting, ['count' => $waiting]) }}</span><a class="sd-btn light" href="{{ route($action, ['status' => 'pending']) }}#list">{{ __('ul_see') }}</a></div>
    @endif

    <div class="sd-box" id="list" style="scroll-margin-top: 110px">
        @include('admin.loans.partials.filter', ['action' => $action, 'hint' => __('sv_hint'), 'anchor' => '#list', 'dates' => ['date_from' => $from, 'date_to' => $to],
            'hidden' => $status !== 'all' ? ['status' => $status] : [],
            'selects' => $kind === 'all' ? ['type' => [__('sv_type'), ['deposit' => __('sv_deposit_title'), 'withdrawal' => __('sv_withdrawal_title')], $type]] : []])
        @includeWhen($office || $counts->keys()->diff(['approved'])->isNotEmpty() || $status !== 'all', 'admin.loans.partials.tabs', ['action' => $action, 'param' => 'status', 'current' => $status, 'anchor' => '#list',
            'keep' => array_filter(['search' => $search, 'type' => $type, 'date_from' => $from, 'date_to' => $to]),
            'tabs' => ['all' => [__('ul_all_zones'), $counts->sum()]] + collect($statuses)->mapWithKeys(fn ($name) => [$name => [translate_status($name), $counts[$name] ?? 0]])->all()])
        @if ($transactions->isEmpty())
            @include('admin.loans.partials.empty', ['action' => $action, 'icon' => 'fa-piggy-bank', 'title' => __('sv_none'), 'text' => __('sv_none_text'), 'filtered' => $filtered || $status !== 'all'])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th class="num">{{ __('sv_after') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($transactions as $transaction)
                        @php $in = $transaction->transaction_type === 'deposit'; @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div>@if ($office)<a href="{{ route('admin.users.show', $transaction->user_id) }}">{{ $transaction->user?->name ?? __('ad_deleted') }}</a>@else<strong>{{ $transaction->user?->name ?? __('ad_deleted') }}</strong>@endif<span class="la-sub">{{ $transaction->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('sv_operation') }}"><span class="{{ $in ? 'sv-in' : 'sv-out' }}"><i class="fas {{ $in ? 'fa-arrow-down' : 'fa-arrow-up' }}" aria-hidden="true"></i>{{ __($transaction->transaction_type) }}</span></td>
                            <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $in ? '+' : '−' }} {{ $money($transaction->amount) }} CDF</strong></td>
                            <td data-label="{{ __('sv_after') }}" class="num">@if ($transaction->status === 'approved')<span class="money">{{ $money($transaction->balance_after) }} CDF</span>@else - @endif</td>
                            <td data-label="{{ __('ph_when') }}"><div>{{ $transaction->transaction_date->format('d/m/Y') }}@if ($office)<span class="la-sub">{{ $transaction->recorder?->name }}</span>@endif</div></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $transaction->status === 'pending', 'off' => $transaction->status === 'rejected'])>{{ translate_status($transaction->status) }}</span></td>
                            <td><div class="la-acts">
                                @if ($office && $transaction->status === 'pending')
                                    <form method="POST" action="{{ route('admin.savings.approve', $transaction) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('sv_sure', ['amount' => $money($transaction->amount), 'name' => $transaction->user?->name])) }})">@csrf<button type="submit" class="sd-btn">{{ __('sv_approve') }}</button></form>
                                @elseif ($transaction->receipt_number)
                                    <a class="sd-btn light" href="{{ route("{$area}.savings.print-receipt", $transaction) }}" target="_blank" rel="noopener" aria-label="{{ __('receipt') }} {{ $transaction->receipt_number }}">{{ __('receipt') }}</a>
                                @endif
                                <a class="sd-btn light" href="{{ route("{$area}.savings.show", $transaction) }}" aria-label="{{ __('open') }} {{ $transaction->transaction_number }}">{{ __('open') }}</a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $transactions])
        @endif
    </div>
</div>
@endsection
