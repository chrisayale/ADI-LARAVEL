@extends('layouts.app')

@section('title', __('dashboard') . ' - ADI-digital')

@include('member.partials.styles')

@php
    $toPay = $lateRepayments->concat($upcomingRepayments);
    $shown = $lateRepayments->take(5)->concat($upcomingRepayments->take($lateRepayments->isEmpty() ? 5 : 2));
    $contact = $member->sacco?->contact() ?? [];
    $collectors = $member->zone?->collectors ?? collect();
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('sd_hello', ['name' => $member->name]) }}</h1>
            <p>@if ($owed['late_days'])<span class="la-warn">{{ trans_choice('mb_say_late', $owed['late_days'], ['count' => $owed['late_days'], 'amount' => format_amount($owed['due'])]) }}</span>
                @elseif ($owed['due'] > 0){{ __('mb_say_today', ['amount' => format_amount($owed['due'])]) }}
                @elseif ($owed['total'] > 0){{ __('mb_on_time') }}
                @else{{ __('mb_no_debt') }}@endif</p></div>
        <div class="sd-actions cp-buttons">
            @if (offers('credit'))<a class="sd-btn" href="{{ route('member.loans.apply') }}"><i class="fas fa-file-pen" aria-hidden="true"></i>{{ __('mb_ask') }}</a>@endif
            @if (offers('savings'))<a class="sd-btn light" href="{{ route('member.savings.my-savings') }}"><i class="fas fa-piggy-bank" aria-hidden="true"></i>{{ __('my_savings') }}</a>@endif
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => (offers('savings') ? [
        __('mb_balance') => [$balance, 'CDF', 'exact' => true],
        __('mb_deposits_waiting') => [$waiting, 'CDF', 'exact' => true],
    ] : []) + (offers('credit') ? [
        __('mb_left') => [$owed['total'], 'CDF', 'exact' => true],
        __('mb_due_today') => [$owed['due'], 'CDF', 'exact' => true],
    ] : [])])

    @include('partials.group-services')

    @if (offers('credit'))
    <section @class(['sd-box', 'mb-box-late' => $lateRepayments->isNotEmpty()])>
        <div class="sd-top"><h2>{{ __('mb_to_pay') }}</h2>@if ($loans->isNotEmpty())<a href="{{ route('member.loans.my-loans') }}">{{ __('my_loans') }}</a>@endif</div>
        @if ($toPay->isEmpty())<p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('mb_nothing_to_pay') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('mb_pay_before') }}</th><th>{{ __('mb_loan') }}</th><th>{{ __('sd_status') }}</th><th class="num">{{ __('ls_to_pay') }}</th></tr></thead>
                <tbody>
                    @foreach ($shown as $repayment)
                        <tr>
                            <td data-label="{{ __('mb_pay_before') }}"><div><strong>{{ $repayment->due_date->format('d/m/Y') }}</strong><span class="la-sub">{{ __('ph_number', ['number' => $repayment->installment_number]) }}</span></div></td>
                            <td data-label="{{ __('mb_loan') }}" @class(['cp-none' => $loans->count() === 1])><a class="la-nw" href="{{ route('member.loans.repayment-schedule', $repayment->loanApplication) }}">{{ $repayment->loanApplication->application_number }}</a></td>
                            <td data-label="{{ __('sd_status') }}">@if ($repayment->status === 'paid')<span class="ul-late">{{ __('cp_only_penalty') }}</span>
                                @elseif ($repayment->is_overdue)<span class="ul-late">{{ __('lo_late_since', ['count' => (int) round($repayment->due_date->copy()->startOfDay()->diffInDays(today()))]) }}</span>
                                @elseif ($repayment->due_date->isToday()){{ __('pc_is_today') }}
                                @else{{ __($repayment->status === 'partial' ? 'partial' : 'mb_coming') }}@endif</td>
                            <td data-label="{{ __('ls_to_pay') }}" class="num"><div><strong class="money">{{ format_amount($repayment->collectable_amount) }} CDF</strong>@if ($repayment->unpaid_penalty > 0 && $repayment->status !== 'paid')<span class="la-sub la-warn">{{ __('cp_line_penalty', ['amount' => format_amount($repayment->unpaid_penalty)]) }}</span>@endif</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($lateRepayments->count() > 5)<p class="mb-muted mt-2">{{ trans_choice('mb_more_late', $lateRepayments->count() - 5, ['count' => $lateRepayments->count() - 5]) }}</p>@endif
        @endif
    </section>
    @endif

    <div class="sd-two">
        <div>
            @if ($loans->isNotEmpty())
                <section class="sd-box">
                    <h2>{{ __('mb_running') }}</h2>
                    @foreach ($loans as $loan)
                        <div class="mb-item">
                            <div class="sd-top" style="margin: 0"><h3>{{ $loan->application_number }}</h3><a href="{{ route('member.loans.show', $loan) }}">{{ __('mb_details') }}</a></div>
                            @include('member.partials.numbers', ['owed' => (array) $loan->owed])
                        </div>
                    @endforeach
                </section>
            @endif
            @if (offers('savings'))
            <section class="sd-box">
                <h2>{{ __('mb_months') }}</h2>
                @if ($months->sum('deposits') + $months->sum('withdrawals') > 0)
                    @include('admin.reports.partials.chart', ['id' => 'savings-chart', 'title' => __('mb_months'), 'labels' => $months->pluck('label'), 'series' => [[__('deposits'), $months->pluck('deposits')], [__('withdrawals'), $months->pluck('withdrawals')]]])
                @else<p class="sd-done">{{ __('mb_no_savings') }}</p>@endif
            </section>
            @endif
        </div>
        <div>
            @if (offers('credit'))
            <section class="sd-box">
                <div class="sd-top"><h2>{{ __('my_applications') }}</h2><a href="{{ route('member.loans.applications') }}">{{ __('view_all') }}</a></div>
                @forelse ($requests as $loan)
                    <div class="mb-item">
                        <h3>{{ format_amount($loan->status === 'approved' ? $loan->amount_approved : $loan->amount_applied) }} CDF</h3>
                        <p class="mb-muted"><a href="{{ route('member.loans.show', $loan) }}" style="color: var(--green); font-weight: 600">{{ $loan->application_number }}</a> · @include('member.partials.state')</p>
                        <p class="mb-muted mt-2">@include('member.partials.message', ['owed' => null])</p>
                    </div>
                @empty<p class="sd-done">{{ __('mb_no_request') }}</p>@endforelse
            </section>
            @endif
            @if ($member->card || $member->sacco?->cardSettings()['price'])
                @php $card = $member->card; $price = $member->sacco->cardSettings()['price']; @endphp
                <section class="sd-box">
                    <h2>{{ __('mk_my_card') }}</h2>
                    <p style="margin: 10px 0 0">@include('admin.cards.state')</p>
                    @if ($card)<p class="mb-muted mt-2">{{ __('mk_from_to', ['from' => $card->valid_from->format('d/m/Y'), 'to' => $card->expires_at->format('d/m/Y')]) }}</p>@endif
                    <p class="mb-muted mt-2">{{ __('mk_my_' . ($card?->state() ?? 'none')) }}@if ($price && in_array($card?->state(), [null, 'soon', 'expired'], true)) {{ __('mk_my_price', ['amount' => format_amount($price) . ' CDF']) }}@endif</p>
                </section>
            @endif
            <section class="sd-box">
                <h2>{{ __('mb_contact') }}</h2>
                <dl class="cp-sum mb-contact">
                    <div><dt>{{ __('membership_number') }}</dt><dd>{{ $member->membership_number ?: '-' }}</dd></div>
                    @if ($member->zone)<div><dt>{{ __('zone') }}</dt><dd>{{ $member->zone->name }}</dd></div>@endif
                    @foreach ($collectors as $collector)<div><dt>{{ __('mb_collector') }}</dt><dd>{{ $collector->name }}</dd></div>@endforeach
                    @if ($contact['phone'] ?? null)<div><dt>{{ __('mb_office') }}</dt><dd><a class="cp-tel" href="tel:{{ preg_replace('/[^\d+]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></dd></div>@endif
                </dl>
            </section>
        </div>
    </div>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('pn_operations') }}</h2>@if (offers('savings') && $movements->isNotEmpty())<a href="{{ route('member.savings.transactions') }}">{{ __('transaction_history') }}</a>@endif</div>
        @if ($movements->isEmpty())<p class="sd-done">{{ __('pn_no_operations') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($movements as $line)
                        <tr>
                            <td data-label="{{ __('ph_when') }}"><strong>{{ $line->date?->format('d/m/Y') }}</strong></td>
                            <td data-label="{{ __('sv_operation') }}"><div>{{ __($line->kind) }}<span class="la-sub">{{ $line->number }}</span></div></td>
                            <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $line->out ? '− ' : '' }}{{ format_amount($line->amount) }} CDF</strong></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $line->status === 'pending', 'off' => $line->status === 'rejected'])>{{ translate_status($line->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
