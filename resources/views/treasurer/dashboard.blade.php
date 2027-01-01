@extends('layouts.app')

@section('title', __('dashboard') . ' - ADI-digital')

@include('collector.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('sd_hello', ['name' => $treasurer->name]) }}</h1><p>{{ trans_choice('tz_hello', $toCheck, ['count' => $toCheck]) }}</p></div>
        <div class="sd-actions cp-buttons">
            @if (offers('credit'))<a class="sd-btn" href="{{ route('treasurer.repayments.collect') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('pc_collect') }}</a>@endif
            @if (offers('savings'))<a class="sd-btn light" href="{{ route('treasurer.savings.create') }}"><i class="fas fa-piggy-bank" aria-hidden="true"></i>{{ __('pc_savings') }}</a>@endif
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('cp_repaid_today') => [$today['repaid'], 'CDF'],
        __('cp_saved_today') => [$today['saved'], 'CDF'],
        __('cp_withdrawn_today') => [$today['withdrawn'], 'CDF'],
        __('cp_net_today') => [$today['net'], 'CDF'],
    ]])

    @include('partials.group-services')

    @if (offers('credit'))
    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('tz_check_title') }} : {{ $toCheck }}</h2>@if ($toCheck > $requests->count())<a href="{{ route('treasurer.verifications.pending') }}">{{ __('tz_all_requests') }}</a>@endif</div>
        @if ($requests->isEmpty())<p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('tz_check_none') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('lo_since') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($requests as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><strong>{{ $loan->user?->name ?? __('ad_deleted') }}</strong><span class="la-sub">{{ $loan->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('la_request') }}"><span class="la-nw">{{ $loan->application_number }}</span></td>
                            <td data-label="{{ __('la_asked') }}" class="num"><strong class="money">{{ format_amount($loan->amount_applied) }} CDF</strong></td>
                            <td data-label="{{ __('lo_since') }}">{{ ($loan->assigned_at ?? $loan->created_at)->format('d/m/Y') }}</td>
                            <td><div class="la-acts"><a class="sd-btn" href="{{ route('treasurer.verifications.show', $loan) }}" aria-label="{{ __('tz_check') }} {{ $loan->application_number }}">{{ __('tz_check') }}</a></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
    @endif

    @if (offers('credit'))
    <section class="sd-box">
        <div class="sd-top">
            <div><h2>{{ __('cp_due_title') }}</h2><span class="la-sub">@if ($due->isNotEmpty()){{ __('cp_due_total', ['amount' => format_amount($due->sum('owed.due'))]) }} · @endif{{ trans_choice('tz_running', $running, ['count' => $running]) }}@if ($late) · <b class="la-warn">{{ trans_choice('cl_late', $late, ['count' => $late]) }}</b>@endif</span></div>
            <a href="{{ route('treasurer.loans.assigned') }}">{{ __('tz_loans_title') }}</a>
        </div>
        @if ($due->isEmpty())<p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('cp_due_none') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('phone') }}</th><th>{{ __('pc_date') }}</th><th class="num">{{ __('cp_due_now') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($due->take(8) as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('treasurer.loans.loan-repayments', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $loan->application_number }}</span></div></td>
                            <td data-label="{{ __('phone') }}">@if ($loan->user)@include('collector.partials.tel', ['person' => $loan->user])@endif</td>
                            <td data-label="{{ __('pc_date') }}">@if ($loan->owed->late_days)<span class="ul-late">{{ __('lo_late_since', ['count' => $loan->owed->late_days]) }}</span>@include('partials.past-end', ['days' => $loan->owed->past_days])@else{{ __('pc_is_today') }}@endif</td>
                            <td data-label="{{ __('cp_due_now') }}" class="num"><strong class="money">{{ format_amount($loan->owed->due) }} CDF</strong></td>
                            <td><div class="la-acts"><a class="sd-btn light" href="{{ route('treasurer.repayments.collect', ['user_id' => $loan->user_id]) }}" aria-label="{{ __('pc_collect') }} {{ $loan->user?->name }}">{{ __('pc_collect') }}</a></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
    @endif

    @if ($followed->isNotEmpty())
        <section class="sd-box">
            <h2>{{ __('tz_followed') }}</h2>
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th class="num">{{ __('pc_late') }}</th><th>{{ __('tz_step') }}</th><th>{{ __('next_follow_up_date') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($followed as $case)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><strong>{{ $case->user?->name ?? __('ad_deleted') }}</strong><span class="la-sub">{{ $case->loanApplication?->application_number }}</span></div></td>
                            <td data-label="{{ __('pc_late') }}" class="num"><div><strong class="money">{{ format_amount($case->amount_overdue) }} CDF</strong><span class="la-sub">{{ trans_choice('tz_days', $case->days_overdue, ['count' => $case->days_overdue]) }}</span></div></td>
                            <td data-label="{{ __('tz_step') }}">{{ __($case->status) }}</td>
                            <td data-label="{{ __('next_follow_up_date') }}"><span @class(['la-warn' => $case->next_follow_up && $case->next_follow_up < today()])>{{ $case->next_follow_up?->format('d/m/Y') ?? '-' }}</span></td>
                            <td><div class="la-acts">@if ($case->loanApplication)<a class="sd-btn light" href="{{ route('treasurer.loans.loan-repayments', $case->loanApplication) }}" aria-label="{{ __('open') }} {{ $case->user?->name }}">{{ __('open') }}</a>@endif</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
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
        <h2>{{ __('pn_operations') }}</h2>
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
