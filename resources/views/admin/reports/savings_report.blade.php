@extends('layouts.app')

@section('title', __('rt_savings') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@php $money = fn ($amount) => number_format($amount, 0, ',', ' '); @endphp

@section('content')
<div class="sd rp">
    @include('admin.reports.partials.head', ['current' => 'admin.reports.savings', 'title' => __('rt_savings'), 'intro' => __('rt_period', ['from' => $dateFrom->format('d/m/Y'), 'to' => $dateTo->format('d/m/Y')]),
        'query' => ['date_from' => $dateFrom->toDateString(), 'date_to' => $dateTo->toDateString(), 'user_id' => $userId]])
    @include('admin.reports.partials.period', ['action' => 'admin.reports.savings', 'name' => 'user_id', 'label' => __('rt_member'), 'blank' => __('rt_all_members'), 'value' => $userId,
        'choices' => $members->mapWithKeys(fn ($member) => [$member->id => trim("{$member->name} ({$member->membership_number})", ' ()') . ($member->membership_number ? ')' : '')])])

    @include('admin.loans.partials.figures', ['figures' => [
        __('ad_deposits') => [$summary['deposits'], 'CDF'],
        __('ad_withdrawals') => [$summary['withdrawals'], 'CDF'],
        __('rt_balance') => [$summary['deposits'] - $summary['withdrawals'], 'CDF'],
        __('rt_pending') => [$summary['pending'], 'CDF'],
    ], 'errors' => new \Illuminate\Support\ViewErrorBag])

    <div class="sd-two">
        <section class="sd-box">
            <h2>{{ __('rt_trend') }}</h2>
            @if ($chart->isEmpty())<p class="sd-done">{{ __('rt_nothing') }}</p>
            @else @include('admin.reports.partials.chart', ['id' => 'savings-chart', 'title' => __('rt_trend'), 'labels' => $chart->pluck('label'), 'series' => [[__('ad_deposits'), $chart->pluck('deposits')], [__('ad_withdrawals'), $chart->pluck('withdrawals')]]])
            @endif
        </section>
        <section class="sd-box">
            <h2>{{ __('rt_savers') }}</h2>
            @if ($savers->isEmpty())<p class="sd-done">{{ __('rt_nothing') }}</p>
            @else
                <ul class="sd-bars">
                    @foreach ($savers as $saver)<li><a><span>{{ $saver['name'] ?? __('ad_deleted') }}</span><b class="money">{{ $money($saver['amount']) }} CDF</b><i style="--part: {{ round($saver['amount'] / $savers[0]['amount'] * 100) }}%" aria-hidden="true"></i></a></li>@endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('rt_detail') }}</h2><span class="la-sub">{{ trans_choice('rt_rows', $transactions->count(), ['count' => $transactions->count()]) }}</span></div>
        @if ($transactions->isEmpty())<p class="sd-done">{{ __('rt_nothing') }}</p>
        @else
            @if ($transactions->count() > $shown)<p class="ul-count">{{ __('rt_more', ['shown' => $shown]) }}</p>@endif
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th class="num">{{ __('sv_after') }}</th><th>{{ __('ph_by') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($transactions->take($shown) as $transaction)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('admin.savings.show', $transaction) }}">{{ $transaction->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $transaction->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('ph_when') }}">{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                            <td data-label="{{ __('sv_operation') }}">{{ __($transaction->transaction_type) }}</td>
                            <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $transaction->transaction_type === 'deposit' ? '+' : '−' }} {{ $money($transaction->amount) }} CDF</strong></td>
                            <td data-label="{{ __('sv_after') }}" class="num">@if ($transaction->status === 'approved')<span class="money">{{ $money($transaction->balance_after) }} CDF</span>@else - @endif</td>
                            <td data-label="{{ __('ph_by') }}">{{ $transaction->recorder?->name ?? '-' }}</td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $transaction->status === 'pending', 'off' => $transaction->status === 'rejected'])>{{ translate_status($transaction->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
