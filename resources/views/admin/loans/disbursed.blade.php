@extends('layouts.app')

@section('title', __('disbursed_loans') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('disbursed_loans') }}</h1>
            <p>{{ __('lo_disbursed_intro') }}</p>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('lo_running') => $count,
        __('la_lent') => [$lent, 'CDF'],
        __('la_repaid') => [$repaid, 'CDF'],
        __('la_left') => [$left, 'CDF'],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.disbursed', 'periodLabel' => __('lo_disbursed_on'), 'hidden' => $state !== 'all' ? ['repayment_status' => $state] : []])
        @include('admin.loans.partials.tabs', [
            'action' => 'admin.loans.disbursed', 'param' => 'repayment_status', 'current' => $state, 'keep' => array_filter(['search' => $search, 'date_range' => $period]),
            'tabs' => ['all' => [__('lo_all'), $count], 'on_track' => [__('lo_on_track'), $count - $lateCount], 'overdue' => [__('lo_late'), $lateCount]],
        ])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.disbursed', 'icon' => 'fa-hand-holding-dollar', 'title' => __('lo_disbursed_none'), 'text' => __('lo_disbursed_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_loan') }}</th><th class="num">{{ __('la_lent') }}</th><th class="num">{{ __('la_repaid') }}</th><th class="num">{{ __('la_left') }}</th><th>{{ __('lo_state') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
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
                                <span class="la-sub la-nw">{{ $loan->disbursed_at?->format('d/m/Y') }}</span>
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
                            <td data-label="{{ __('lo_state') }}">@if ($loan->late_since && in_array($loan->status, ['disbursed', 'defaulted']))<span class="sd-state off">{{ __('lo_late_since', ['count' => $loan->late_days]) }}</span>@include('partials.past-end', ['days' => $loan->past_end_days])@else<span class="sd-state">{{ __('lo_on_track') }}</span>@endif</td>
                            <td><div class="la-acts">
                                @if ($loan->balance == 0)
                                    <form method="POST" action="{{ route('admin.loans.mark-completed', $loan) }}" onsubmit="return confirm(@js(__('confirm_mark_completed')))">
                                        @csrf
                                        <button type="submit" class="sd-btn">{{ __('lo_finish') }}</button>
                                    </form>
                                @endif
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
