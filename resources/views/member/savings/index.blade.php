@extends('layouts.app')

@section('title', __('my_savings') . ' - ADI-digital')

@include('member.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('my_savings') }}</h1><p>{{ __('mb_savings_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('member.savings.transactions') }}"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i>{{ __('transaction_history') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('mb_balance') => [$balance, 'CDF', 'exact' => true],
        __('total_deposits') => [$all['deposits'], 'CDF', 'exact' => true],
        __('total_withdrawals') => [$all['withdrawals'], 'CDF', 'exact' => true],
    ]])

    @if ($pending->isNotEmpty())
        <section class="sd-box ls-next">
            <h2>{{ __('mb_waiting') }}</h2>
            <p class="mb-muted">{{ __('mb_waiting_text') }}</p>
            <dl class="cp-sum">
                @foreach ($pending as $row)<div><dt>{{ __($row->transaction_type) }} · {{ $row->transaction_date?->format('d/m/Y') }}</dt><dd>{{ $row->transaction_type === 'withdrawal' ? '− ' : '' }}{{ format_amount($row->amount) }} CDF</dd></div>@endforeach
            </dl>
        </section>
    @endif

    <div class="sd-two">
        <section class="sd-box">
            <h2>{{ __('mb_months') }}</h2>
            @if ($months->sum('deposits') + $months->sum('withdrawals') > 0)
                @include('admin.reports.partials.chart', ['id' => 'savings-chart', 'title' => __('mb_months'), 'labels' => $months->pluck('label'), 'series' => [[__('deposits'), $months->pluck('deposits')], [__('withdrawals'), $months->pluck('withdrawals')]]])
            @else<p class="sd-done">{{ __('mb_no_savings') }}</p>@endif
        </section>
        <section class="sd-box">
            <h2>{{ __('mb_year', ['year' => today()->year]) }}</h2>
            <dl class="cp-sum">
                <div><dt>{{ __('deposits') }}</dt><dd>{{ format_amount($year['deposits']) }} CDF</dd></div>
                <div><dt>{{ __('withdrawals') }}</dt><dd>{{ $year['withdrawals'] > 0 ? '− ' : '' }}{{ format_amount($year['withdrawals']) }} CDF</dd></div>
                <div><dt>{{ __('mb_year_net') }}</dt><dd>{{ format_amount($year['net']) }} CDF</dd></div>
            </dl>
        </section>
    </div>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('recent_transactions') }}</h2>@if ($count > $recent->count())<a href="{{ route('member.savings.transactions') }}">{{ __('mb_see_all', ['count' => $count]) }}</a>@endif</div>
        @include('collector.partials.savings', ['none' => __('mb_no_savings')])
    </section>
</div>
@endsection
