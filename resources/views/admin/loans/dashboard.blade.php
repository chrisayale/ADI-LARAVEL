@extends('layouts.app')

@section('title', __('msg_loans_dashboard') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@php
    $count = fn (string $status) => (int) ($steps[$status]->total ?? 0);
    $follow = ['pending' => 'admin.loans.pending', 'under_verification' => 'admin.loans.under-verification', 'verified' => 'admin.loans.verified', 'approved' => 'admin.loans.approved', 'disbursed' => 'admin.loans.disbursed', 'completed' => 'admin.loans.completed'];
    $most = max(1, (int) $steps->max('total'));
    $all = $repaid + $left;
    $todo = array_filter([
        'assign' => $count('pending') ? ['fa-user-tie', __('la_pending'), $count('pending'), __('ld_assign_text'), route('admin.loans.pending'), __('open')] : null,
        'decide' => $count('verified') ? ['fa-scale-balanced', __('ld_decide'), $count('verified'), __('ld_decide_text'), route('admin.loans.verified'), __('open')] : null,
        'pay' => $count('approved') ? ['fa-money-bill-wave', __('ld_pay_out'), $count('approved'), __('ld_pay_out_text'), route('admin.loans.approved'), __('open')] : null,
        'late' => $withoutFollowUp ? ['fa-clock', __('ld_follow'), $withoutFollowUp, __('ld_follow_text'), route('admin.loans.defaulters', ['status' => 'new']), __('open')] : null,
    ]);
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('msg_loans_dashboard') }}</h1><p>{{ __('ld_intro') }}</p></div>
        <div class="sd-actions">
            <a class="sd-btn light" href="{{ route('admin.loans.index') }}">{{ __('all_loans') }}</a>
            <a class="sd-btn" href="{{ route('admin.loans.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('new_loan_application') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('la_lent') => [$lent, 'CDF'],
        __('la_repaid') => [$repaid, 'CDF'],
        __('la_left') => [$left, 'CDF'],
        __('lo_late_loans') => $lateCount,
    ]])

    <div class="sd-two">
        <div>
            <section class="sd-box">@include('admin.partials.todo', ['items' => $todo, 'none' => __('ld_none')])</section>
            <section class="sd-box">
                <h2>{{ __('ld_months') }}</h2>
                @if ($months->sum('lent') + $months->sum('repaid') > 0)
                    @include('admin.reports.partials.chart', ['id' => 'loans-chart', 'title' => __('ld_months'), 'labels' => $months->pluck('label'), 'series' => [[__('ld_lent'), $months->pluck('lent')], [__('la_repaid'), $months->pluck('repaid')]]])
                @else<p class="sd-done">{{ __('ld_no_months') }}</p>@endif
            </section>
        </div>
        <section class="sd-box">
            <h2>{{ __('ld_steps') }}</h2>
            @if ($running)<p class="la-sub" style="margin: 6px 0 0">{{ __('ld_share', ['part' => $all > 0 ? (int) floor($repaid / $all * 100) : 0, 'late' => $lateCount, 'running' => $running]) }}</p>@endif
            <ul class="sd-bars">
                @foreach (['pending', 'under_verification', 'verified', 'approved', 'disbursed', 'defaulted', 'completed', 'rejected'] as $status)
                    <li><a href="{{ isset($follow[$status]) ? route($follow[$status]) : ($status === 'defaulted' ? route('admin.loans.index', ['status' => $status]) : route('admin.loans.applications', ['status' => $status])) }}" style="--part: {{ $count($status) / $most * 100 }}%">
                        <span>{{ translate_status($status) }}<span class="la-sub">{{ format_amount($steps[$status]->amount ?? 0) }} CDF</span></span><b>{{ $count($status) }}</b><i aria-hidden="true"></i>
                    </a></li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('ld_late') }}</h2>@if ($lateLoans->isNotEmpty())<a href="{{ route('admin.loans.defaulters') }}">{{ __('view_all') }}</a>@endif</div>
        @if ($lateLoans->isEmpty())<p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('ld_no_late') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_loan') }}</th><th class="num">{{ __('la_left') }}</th><th>{{ __('ad_delay') }}</th><th>{{ __('lo_follow') }}</th></tr></thead>
                <tbody>
                    @foreach ($lateLoans as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div>{{ $loan->user?->name ?? __('ad_deleted') }}<span class="la-sub">{{ $loan->user?->phone_number }}</span></div></td>
                            <td data-label="{{ __('la_loan') }}"><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->application_number }}</a></td>
                            <td data-label="{{ __('la_left') }}" class="num"><span class="money">{{ format_amount($loan->collectionSummary()['remaining']) }} CDF</span></td>
                            <td data-label="{{ __('ad_delay') }}"><span class="ul-late">{{ __('lo_late_since', ['count' => $loan->late_days]) }}</span>@include('partials.past-end', ['days' => $loan->past_end_days])</td>
                            <td data-label="{{ __('lo_follow') }}">{{ __(($step = $loan->defaulterTracking?->status ?? 'new') === 'new' ? 'lo_not_followed' : $step) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('ld_recent') }}</h2>@if ($recent->isNotEmpty())<a href="{{ route('admin.loans.applications') }}">{{ __('view_all') }}</a>@endif</div>
        @if ($recent->isEmpty())<p class="sd-done">{{ __('ld_no_recent') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th>{{ __('ph_when') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($recent as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}">{{ $loan->user?->name ?? __('ad_deleted') }}</td>
                            <td data-label="{{ __('la_request') }}"><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->application_number }}</a></td>
                            <td data-label="{{ __('ph_when') }}">{{ $loan->created_at->translatedFormat('d M Y') }}</td>
                            <td data-label="{{ __('la_asked') }}" class="num"><span class="money">{{ format_amount($loan->amount_applied) }} CDF</span></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => in_array($loan->status, ['pending', 'under_verification']), 'off' => in_array($loan->status, ['rejected', 'defaulted'])])>{{ translate_status($loan->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
