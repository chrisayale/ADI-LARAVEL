@extends('layouts.app')

@section('title', __('transaction_history') . ' - ADI-digital')

@include('member.partials.styles')

@php $filtered = $search !== '' || $from || $to; @endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('transaction_history') }}</h1><p>{{ __('mb_history_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('member.savings.my-savings') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('my_savings') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('deposits') => [$totals['deposits'], 'CDF', 'exact' => true],
        __('withdrawals') => [$totals['withdrawals'], 'CDF', 'exact' => true],
        __($filtered ? 'mb_net_shown' : 'mb_balance') => [$totals['net'], 'CDF', 'exact' => true],
    ]])

    <section class="sd-box" id="list">
        @include('admin.loans.partials.tabs', [
            'tabs' => ['all' => [__('mb_all'), $counts['all']], 'deposit' => [__('deposits'), $counts['deposit']], 'withdrawal' => [__('withdrawals'), $counts['withdrawal']]],
            'current' => $type, 'action' => 'member.savings.transactions', 'param' => 'type', 'tabsLabel' => __('sv_operation'),
            'keep' => array_filter(['search' => $search, 'date_from' => $from, 'date_to' => $to]), 'anchor' => '#list',
        ])
        @include('admin.loans.partials.filter', [
            'action' => 'member.savings.transactions', 'hidden' => $type === 'all' ? [] : ['type' => $type], 'hint' => __('mb_number_hint'),
            'dates' => ['date_from' => $from, 'date_to' => $to], 'anchor' => '#list',
        ])
        @if ($transactions->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'member.savings.transactions', 'icon' => 'fa-piggy-bank', 'title' => __('mb_no_savings'), 'text' => __('mb_no_savings_text'), 'filtered' => $filtered || $type !== 'all'])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th class="num">{{ __('sv_after') }}</th><th>{{ __('ph_by') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($transactions as $row)
                        <tr>
                            <td data-label="{{ __('ph_when') }}"><strong>{{ $row->transaction_date?->format('d/m/Y') }}</strong></td>
                            <td data-label="{{ __('sv_operation') }}"><div>{{ __($row->transaction_type) }}<span class="la-sub">{{ $row->transaction_number }}</span></div></td>
                            <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $row->transaction_type === 'deposit' ? '+' : '−' }} {{ format_amount($row->amount) }} CDF</strong></td>
                            <td data-label="{{ __('sv_after') }}" class="num">@if ($row->status === 'approved')<span class="money">{{ format_amount($row->balance_after) }} CDF</span>@else - @endif</td>
                            <td data-label="{{ __('ph_by') }}">{{ $row->recorder?->name ?? '-' }}</td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $row->status === 'pending', 'off' => $row->status === 'rejected'])>{{ translate_status($row->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $transactions])
        @endif
    </section>
</div>
@endsection
