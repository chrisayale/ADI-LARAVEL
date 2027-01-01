@extends('layouts.app')

@section('title', __('all_loans') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('all_loans') }}</h1>
            <p>{{ __('lo_index_intro') }}</p>
        </div>
        <div class="sd-actions">
            <a class="sd-btn light" href="{{ route('admin.loans.dashboard') }}">{{ __('msg_loans_dashboard') }}</a>
            <a class="sd-btn" href="{{ route('admin.loans.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('new_loan_application') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('lo_granted') => $counts->sum(),
        __('la_lent') => [$lent, 'CDF'],
        __('la_repaid') => [$repaid, 'CDF'],
        __('la_left') => [$left, 'CDF'],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.index', 'periodLabel' => __('lo_approved_on'), 'hidden' => $status !== 'all' ? ['status' => $status] : []])
        @include('admin.loans.partials.tabs', [
            'action' => 'admin.loans.index', 'param' => 'status', 'current' => $status, 'keep' => array_filter(['search' => $search, 'date_range' => $period]),
            'tabs' => ['all' => [__('lo_all'), $counts->sum()]] + collect($statuses)->filter(fn ($name) => ! empty($counts[$name]) || $status === $name)
                ->mapWithKeys(fn ($name) => [$name => [translate_status($name), $counts[$name] ?? 0]])->all(),
        ])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.index', 'icon' => 'fa-hand-holding-dollar', 'title' => __('lo_index_none'), 'text' => __('lo_index_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_loan') }}</th><th class="num">{{ __('la_lent') }}</th><th class="num">{{ __('la_repaid') }}</th><th class="num">{{ __('la_left') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        @php
                            $sum = $loan->collectionSummary();
                            $all = $sum['paid'] + $sum['remaining'];
                            $part = $all > 0 ? (int) floor($sum['paid'] / $all * 100) : 0;
                        @endphp
                        <tr>
                            @include('admin.loans.partials.member')
                            <td data-label="{{ __('la_loan') }}"><div>
                                <span class="la-nw">{{ $loan->application_number }}</span>
                                <span class="la-sub la-nw">{{ $loan->approved_at?->format('d/m/Y') }}</span>
                            </div></td>
                            <td data-label="{{ __('la_lent') }}" class="num"><span class="money">{{ $money($loan->amount_approved) }} CDF</span></td>
                            <td data-label="{{ __('la_repaid') }}" class="num"><div>
                                @if ($loan->status === 'approved') <span class="la-sub">{{ __('la_not_paid_out') }}</span>
                                @else
                                    <span class="money">{{ $money($sum['paid']) }} CDF</span>
                                    <i class="la-bar" role="img" aria-label="{{ $part }} %" style="--part: {{ $part }}%"></i>
                                @endif
                            </div></td>
                            <td data-label="{{ __('la_left') }}" class="num"><div>
                                @if ($loan->status === 'approved') -
                                @else
                                    <span class="money">{{ $money($sum['remaining']) }} CDF</span>
                                    @if ($sum['penalties'] > 0) <span class="la-sub la-warn">{{ __('la_penalties', ['amount' => $money($sum['penalties'])]) }}</span> @endif
                                @endif
                            </div></td>
                            <td data-label="{{ __('sd_status') }}">@if ($loan->late_since && in_array($loan->status, ['disbursed', 'defaulted']))<span class="sd-state off">{{ __('lo_late_since', ['count' => $loan->late_days]) }}</span>@include('partials.past-end', ['days' => $loan->past_end_days])@else<span class="sd-state">{{ translate_status($loan->status) }}</span>@endif</td>
                            <td><div class="la-acts">

                                <a class="sd-btn light" href="{{ route('admin.loans.show', $loan) }}" aria-label="{{ __('open') }} {{ $loan->application_number }}">{{ __('open') }}</a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $loans])
        @endif
    </div>
</div>
@endsection
