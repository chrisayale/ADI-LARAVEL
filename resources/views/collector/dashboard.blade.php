@extends('layouts.app')

@section('title', __('dashboard') . ' - ADI-digital')

@include('collector.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('sd_hello', ['name' => $collector->name]) }}</h1><p>{{ trans_choice('cp_hello_text', $due->count(), ['count' => $due->count()]) }}</p></div>
        <div class="sd-actions cp-buttons">
            @if (offers('credit'))<a class="sd-btn" href="{{ route('collector.payments.collect') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('pc_collect') }}</a>@endif
            @if (offers('savings'))<a class="sd-btn light" href="{{ route('collector.savings.create') }}"><i class="fas fa-piggy-bank" aria-hidden="true"></i>{{ __('pc_savings') }}</a>@endif
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('cp_repaid_today') => [$today['repaid'], 'CDF'],
        __('cp_saved_today') => [$today['saved'], 'CDF'],
        __('cp_withdrawn_today') => [$today['withdrawn'], 'CDF'],
        __('cp_net_today') => [$today['net'], 'CDF'],
    ]])

    @include('partials.group-services')

    @if ($zones->isEmpty())
        @include('collector.partials.no-zone')
    @else
        @if (offers('credit'))
        <section class="sd-box">
            <div class="sd-top">
                <div><h2>{{ __('cp_due_title') }}</h2>@if ($due->isNotEmpty())<span class="la-sub">{{ __('cp_due_total', ['amount' => format_amount($due->sum('due'))]) }}</span>@endif</div>
                @if ($due->count() > 8)<a href="{{ route('collector.payments.collect') }}">{{ __('cp_due_all', ['count' => $due->count()]) }}</a>@endif
            </div>
            @if ($due->isEmpty())<p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('cp_due_none') }}</p>
            @else
                <table class="la-table">
                    <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('phone') }}</th><th>{{ __('pc_date') }}</th><th class="num">{{ __('cp_due_now') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                    <tbody>
                        @foreach ($due->take(8) as $client)
                            <tr>
                                <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('collector.members.show', $client->member) }}">{{ $client->member->name }}</a><span class="la-sub">{{ $client->member->membership_number }} · {{ $client->member->zone?->name }}</span></div></td>
                                <td data-label="{{ __('phone') }}">@include('collector.partials.tel', ['person' => $client->member])</td>
                                <td data-label="{{ __('pc_date') }}">@if ($client->late_days)<span class="ul-late">{{ __('lo_late_since', ['count' => $client->late_days]) }}</span>@include('partials.past-end', ['days' => $client->past_days])@else{{ __('pc_is_today') }}@endif</td>
                                <td data-label="{{ __('cp_due_now') }}" class="num"><strong class="money">{{ format_amount($client->due) }} CDF</strong></td>
                                <td><div class="la-acts"><a class="sd-btn light" href="{{ route('collector.payments.collect', ['user_id' => $client->member->id]) }}" aria-label="{{ __('pc_collect') }} {{ $client->member->name }}">{{ __('pc_collect') }}</a></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
        @endif

        <section class="sd-box">
            <h2>{{ __('cp_zones') }}</h2>
            <ul class="cp-zones">
                @foreach ($zones as $zone)
                    <li><a href="{{ route('collector.members.index', ['zone_id' => $zone->id]) }}"><strong>{{ $zone->name }}</strong>
                        <span>{{ trans_choice('cp_zone_members', $zone->members, ['count' => $zone->members]) }}@if ($zone->late) · <b class="la-warn">{{ trans_choice('cl_late', $zone->late, ['count' => $zone->late]) }}</b>@endif</span>
                        <span>{{ __('cp_zone_due', ['amount' => format_amount($zone->due)]) }}</span></a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="sd-two">
        <section class="sd-box">
            <h2>{{ __('pn_months') }}</h2>
            @if ($months->sum('repaid') + $months->sum('saved') > 0)
                @include('admin.reports.partials.chart', ['id' => 'collected-chart', 'title' => __('pn_months'), 'labels' => $months->pluck('label'), 'series' => [[__('ad_deposits'), $months->pluck('saved')], [__('rt_received'), $months->pluck('repaid')]]])
            @else<p class="sd-done">{{ __('pn_no_operations') }}</p>@endif
        </section>
        <section class="sd-box">
            <h2>{{ __('cp_month') }}</h2>
            <dl class="cp-sum">
                @foreach (['cp_kind_repayment' => 'repaid', 'cp_kind_deposit' => 'saved', 'cp_kind_withdrawal' => 'withdrawn', 'cp_month_net' => 'net'] as $label => $key)
                    <div><dt>{{ __($label) }}</dt><dd>{{ $key === 'withdrawn' && $month[$key] > 0 ? '− ' : '' }}{{ format_amount($month[$key]) }} CDF</dd></div>
                @endforeach
            </dl>
        </section>
    </div>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('pn_operations') }}</h2>@if ($operations->isNotEmpty())<a href="{{ route('collector.transactions.index') }}">{{ __('cp_history') }}</a>@endif</div>
        @if ($operations->isEmpty())<p class="sd-done">{{ __('pn_no_operations') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($operations as $line)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><strong>{{ $line->member?->name ?? __('ad_deleted') }}</strong><span class="la-sub">{{ $line->member?->membership_number }}</span></div></td>
                            <td data-label="{{ __('ph_when') }}">{{ $line->date?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('sv_operation') }}">@if ($line->link)<a href="{{ $line->link }}">{{ __($line->kind) }}</a>@else{{ __($line->kind) }}@endif</td>
                            <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $line->out ? '−' : '+' }} {{ format_amount($line->amount) }} CDF</strong></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $line->status === 'pending', 'off' => $line->status === 'rejected'])>{{ translate_status($line->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
