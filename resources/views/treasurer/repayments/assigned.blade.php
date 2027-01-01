@extends('layouts.app')

@section('title', __('tz_loans_title') . ' - ADI-digital')

@include('collector.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('tz_loans_title') }}</h1><p>{{ __('tz_loans_intro') }}</p></div>
        <a class="sd-btn" href="{{ route('treasurer.repayments.collect') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('pc_collect') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('lo_running') => $running,
        __('la_lent') => [$lent, 'CDF'],
        __('la_left') => [$owed['remaining'], 'CDF'],
        __('cp_due_now') => [$owed['due'], 'CDF'],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'treasurer.loans.assigned', 'filtered' => $search !== '', 'hidden' => $state !== 'all' ? ['state' => $state] : []])
        @include('admin.loans.partials.tabs', ['action' => 'treasurer.loans.assigned', 'param' => 'state', 'current' => $state, 'keep' => array_filter(['search' => $search]),
            'tabs' => collect(['all' => 'lo_all', 'late' => 'lo_late', 'on_track' => 'lo_on_track', 'approved' => 'tz_not_paid_out', 'completed' => 'tz_finished'])->map(fn ($label, $name) => [__($label), $counts[$name]])->all()])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'treasurer.loans.assigned', 'icon' => 'fa-hand-holding-dollar', 'title' => __('tz_loans_none'), 'text' => __('tz_loans_none_text'), 'filtered' => $search !== '' || $state !== 'all'])
        @else
            <table class="la-table la-tight">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_lent') }}</th><th class="num">{{ __('la_repaid') }}</th><th class="num">{{ __('la_left') }}</th><th>{{ __('lo_state') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        @php
                            $sum = $loan->collectionSummary(); $all = $sum['paid'] + $sum['remaining']; $part = $all > 0 ? (int) floor($sum['paid'] / $all * 100) : 0;
                            $open = in_array($loan->status, \App\Models\LoanApplication::RUNNING, true);
                        @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('treasurer.loans.loan-repayments', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $loan->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('la_lent') }}"><div><strong class="money">{{ format_amount($loan->amount_approved) }} CDF</strong><span class="la-sub la-nw">{{ $loan->application_number }}</span><span class="la-sub la-nw">{{ $loan->disbursed_at?->format('d/m/Y') }}</span></div></td>
                            <td data-label="{{ __('la_repaid') }}" class="num"><div>@if ($loan->status === 'approved')<span class="la-sub">{{ __('la_not_paid_out') }}</span>@else<span class="money">{{ format_amount($sum['paid']) }} CDF</span><i class="la-bar" role="img" aria-label="{{ $part }} %" style="--part: {{ $part }}%"></i>@endif</div></td>
                            <td data-label="{{ __('la_left') }}" class="num"><div>@if ($loan->status === 'approved') - @else<span class="money">{{ format_amount($sum['remaining']) }} CDF</span>@if ($sum['penalties'] > 0)<span class="la-sub la-warn">{{ __('la_penalties', ['amount' => format_amount($sum['penalties'])]) }}</span>@endif @endif</div></td>
                            <td data-label="{{ __('lo_state') }}">@if ($open && $loan->late_since)<span class="sd-state off">{{ __('lo_late_since', ['count' => $loan->late_days]) }}</span>@include('partials.past-end', ['days' => $loan->past_end_days])@else<span @class(['sd-state', 'pending' => $loan->status === 'approved'])>{{ $open ? __('lo_on_track') : translate_status($loan->status) }}</span>@endif</td>
                            <td><div class="la-acts">@if ($open && $sum['remaining'] > 0)<a class="sd-btn" href="{{ route('treasurer.repayments.collect', ['user_id' => $loan->user_id]) }}" aria-label="{{ __('pc_collect') }} {{ $loan->user?->name }}">{{ __('pc_collect') }}</a>@endif<a class="sd-btn light" href="{{ route('treasurer.loans.loan-repayments', $loan) }}" aria-label="{{ __('open') }} {{ $loan->application_number }}">{{ __('open') }}</a></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $loans])
        @endif
    </div>
</div>
@endsection
