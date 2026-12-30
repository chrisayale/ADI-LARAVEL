@extends('layouts.app')

@section('title', __('cp_records') . ' - ADI-digital')

@include('collector.partials.styles')

@php $filtered = $from || $to || $kind !== 'all'; $search = ''; @endphp

@push('styles')
<style>
    .cp-period { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; }
    @media (max-width: 640px) { .cp-period { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); } .sd #list .cp-period > div:first-of-type { grid-column: auto; } .cp-period input { min-width: 0; width: 100%; padding-inline: 10px; } .cp-period .sd-btn { grid-column: 1 / -1; } }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('cp_records') }}</h1><p>{{ __('cp_records_intro') }}</p></div>
        <div class="sd-actions cp-buttons">
            @if (offers('credit'))<a class="sd-btn" href="{{ route('collector.payments.collect') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('pc_collect') }}</a>@endif
            @if (offers('savings'))<a class="sd-btn light" href="{{ route('collector.savings.create') }}"><i class="fas fa-piggy-bank" aria-hidden="true"></i>{{ __('pc_savings') }}</a>@endif
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('cp_kind_repayment') => [$sums['repaid'], 'CDF'],
        __('cp_kind_deposit') => [$sums['saved'], 'CDF'],
        __('cp_kind_withdrawal') => [$sums['withdrawn'], 'CDF'],
        __('cp_net') => [$sums['net'], 'CDF'],
    ]])

    <div class="sd-box" id="list" style="scroll-margin-top: 110px">
        <form class="la-filter cp-period" method="GET" action="{{ route('collector.transactions.index') }}#list">
            @if ($kind !== 'all')<input type="hidden" name="type" value="{{ $kind }}">@endif
            <div><label for="date_from">{{ __('sv_from') }}</label><input type="date" id="date_from" name="date_from" value="{{ $from }}"></div>
            <div><label for="date_to">{{ __('sv_to') }}</label><input type="date" id="date_to" name="date_to" value="{{ $to }}"></div>
            <button type="submit" class="sd-btn">{{ __('rt_show') }}</button>
            @if ($from || $to)<a class="sd-btn light" href="{{ route('collector.transactions.index', $kind !== 'all' ? ['type' => $kind] : []) }}#list">{{ __('la_clear') }}</a>@endif
        </form>
        @include('admin.loans.partials.tabs', ['action' => 'collector.transactions.index', 'param' => 'type', 'current' => $kind, 'anchor' => '#list', 'tabsLabel' => __('sv_operation'),
            'keep' => array_filter(['date_from' => $from, 'date_to' => $to]),
            'tabs' => ['all' => [__('la_all'), $counts->sum()]] + collect(['repayment', 'deposit', 'withdrawal'])->mapWithKeys(fn ($name) => [$name => [__("cp_kind_{$name}"), $counts[$name] ?? 0]])->all()])
        @if ($rows->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'collector.transactions.index', 'icon' => 'fa-receipt', 'title' => __('cp_records_none'), 'text' => __('cp_records_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php $line = $row->record; $loan = $row->kind === 'repayment' ? $line->loanRepayment?->loanApplication : null; @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><strong>{{ $line->user?->name ?? __('ad_deleted') }}</strong><span class="la-sub">{{ $line->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('ph_when') }}"><div class="la-nw">{{ ($line->payment_date ?? $line->transaction_date)?->format('d/m/Y') }}<span class="la-sub">{{ $line->created_at?->format('H:i') }}</span></div></td>
                            <td data-label="{{ __('sv_operation') }}"><div>{{ __($row->kind === 'repayment' ? 'pn_repayment' : $row->kind) }}<span class="la-sub">@if ($loan){{ __('cp_loan_of', ['number' => $loan->application_number ?? $loan->id, 'line' => $line->loanRepayment->installment_number]) }} · {{ __($line->payment_method) }}@else{{ $line->transaction_number }}@endif</span></div></td>
                            <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $row->kind === 'withdrawal' ? '−' : '+' }} {{ format_amount($line->amount) }} CDF</strong></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $line->status === 'pending', 'off' => in_array($line->status, ['rejected', 'reversed', 'failed'])])>{{ translate_status($line->status) }}</span></td>
                            <td>@if ($row->kind === 'repayment')<div class="la-acts"><a class="sd-btn light" href="{{ route('collector.payments.receipt', $line) }}" aria-label="{{ __('receipt') }} {{ $line->receipt_number }}"><i class="fas fa-receipt" aria-hidden="true"></i>{{ __('receipt') }}</a></div>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $rows])
        @endif
    </div>
</div>
@endsection
