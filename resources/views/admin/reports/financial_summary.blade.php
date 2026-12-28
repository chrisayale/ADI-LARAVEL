@extends('layouts.app')

@section('title', __('rt_money') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@php $money = fn ($amount) => number_format($amount, 0, ',', ' '); @endphp

@section('content')
<div class="sd rp">
    @include('admin.reports.partials.head', ['current' => 'admin.reports.financial-summary', 'title' => __('rt_money') . ' ' . $year, 'intro' => __('rt_money_intro'), 'query' => ['year' => $year]])
    <div class="rp-filter"><form class="la-filter" method="GET" action="{{ route('admin.reports.financial-summary') }}">
        <div style="flex: 0 1 200px"><label for="year">{{ __('rt_year') }}</label><select id="year" name="year" onchange="this.form.submit()">@foreach (range(now()->year, 2020) as $choice)<option value="{{ $choice }}" @selected($choice === $year)>{{ $choice }}</option>@endforeach</select></div>
        <noscript><button type="submit" class="sd-btn">{{ __('rt_show') }}</button></noscript>
    </form></div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('ad_deposits') => [$totals['total_deposits'], 'CDF'],
        __('ad_withdrawals') => [$totals['total_withdrawals'], 'CDF'],
        __('rt_lent') => [$totals['lent'], 'CDF'],
        __('rt_received') => [$totals['repaid'], 'CDF'],
    ]])

    <div class="sd-two">
        <section class="sd-box">
            <h2>{{ __('rt_loans_money') }}</h2>
            @if ($totals['lent'] + $totals['repaid'] > 0)
                @include('admin.reports.partials.chart', ['id' => 'loans-chart', 'title' => __('rt_loans_money'), 'labels' => $months->pluck('short'), 'series' => [[__('rt_received'), $months->pluck('repaid')], [__('rt_lent'), $months->pluck('lent')]]])
            @else<p class="sd-done">{{ __('rt_nothing') }}</p>@endif
        </section>
        <section class="sd-box">
            <h2>{{ __('rt_now') }}</h2>
            <dl class="rp-facts">
                <div><dt>{{ __('rt_now_members') }}</dt><dd>{{ __('rt_now_of', ['active' => $totals['active_members'], 'total' => $totals['total_members']]) }}</dd></div>
                <div><dt>{{ __('rt_now_savings') }}</dt><dd class="money">{{ $money($totals['savings']) }} CDF</dd></div>
                <div><dt>{{ __('rt_now_loans') }}</dt><dd>{{ $totals['running'] }}@if ($totals['late'])<small class="la-warn">{{ trans_choice('rt_now_late', $totals['late'], ['count' => $totals['late']]) }}</small>@endif</dd></div>
                <div><dt>{{ __('rt_left') }}</dt><dd class="money">{{ $money($totals['left']) }} CDF</dd></div>
            </dl>
        </section>
    </div>

    <section class="sd-box">
        <h2>{{ __('rt_trend') }}</h2>
        @if ($totals['total_deposits'] + $totals['total_withdrawals'] > 0)
            @include('admin.reports.partials.chart', ['id' => 'savings-chart', 'title' => __('rt_trend'), 'labels' => $months->pluck('short'), 'series' => [[__('ad_deposits'), $months->pluck('deposits')], [__('ad_withdrawals'), $months->pluck('withdrawals')]]])
        @else<p class="sd-done">{{ __('rt_nothing') }}</p>@endif
    </section>

    <section class="sd-box">
        <h2>{{ __('rt_months') }}</h2>
        <p class="ul-count">{{ __('rt_net') }} : {{ mb_strtolower(__('rt_net_help')) }}</p>
        <table class="la-table rp-table">
            <thead><tr><th>{{ __('rt_month') }}</th><th class="num">{{ __('ad_deposits') }}</th><th class="num">{{ __('ad_withdrawals') }}</th><th class="num">{{ __('rt_lent') }}</th><th class="num">{{ __('rt_received') }}</th><th class="num">{{ __('mk_title') }}</th><th class="num">{{ __('rt_net') }}</th></tr></thead>
            <tbody>
                @foreach ([...$months, ['label' => __('rt_total'), 'deposits' => $totals['total_deposits'], 'withdrawals' => $totals['total_withdrawals'], 'lent' => $totals['lent'], 'repaid' => $totals['repaid'], 'cards' => $totals['cards'], 'net' => $totals['net']]] as $row)
                    <tr @class(['rp-total' => $loop->last])>
                        <td data-label="{{ __('rt_month') }}"><strong>{{ ucfirst($row['label']) }}</strong></td>
                        @foreach (['deposits' => 'ad_deposits', 'withdrawals' => 'ad_withdrawals', 'lent' => 'rt_lent', 'repaid' => 'rt_received', 'cards' => 'mk_title', 'net' => 'rt_net'] as $key => $label)
                            <td data-label="{{ __($label) }}" @class(['num', 'la-warn' => $key === 'net' && $row[$key] < 0])><span class="money">{{ $money($row[$key]) }} CDF</span></td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
</div>
@endsection
