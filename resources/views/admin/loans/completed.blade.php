@extends('layouts.app')

@section('title', __('completed_loans') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('completed_loans') }}</h1>
            <p>{{ __('lo_completed_intro') }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('admin.loans.export-report', array_filter(['type' => 'completed', 'search' => $search])) }}"><i class="fas fa-download" aria-hidden="true"></i>{{ __('export_list') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('lo_repaid_loans') => $count,
        __('la_lent') => [$lent, 'CDF'],
        __('la_repaid') => [$repaid, 'CDF'],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.completed', 'periodLabel' => __('lo_completed_on')])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.completed', 'icon' => 'fa-circle-check', 'title' => __('lo_completed_none'), 'text' => __('lo_completed_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_loan') }}</th><th class="num">{{ __('la_lent') }}</th><th class="num">{{ __('la_repaid') }}</th><th>{{ __('lo_completed_on') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        @php
                            $sum = $loan->collectionSummary();
                        @endphp
                        <tr>
                            @include('admin.loans.partials.member')
                            <td data-label="{{ __('la_loan') }}"><div>
                                <span class="la-nw">{{ $loan->application_number }}</span>
                                <span class="la-sub">{{ $loan->interest_rate_label ?? $loan->approved_at?->format('d/m/Y') }}</span>
                            </div></td>
                            <td data-label="{{ __('la_lent') }}" class="num"><span class="money">{{ $money($loan->amount_approved) }} CDF</span></td>
                            <td data-label="{{ __('la_repaid') }}" class="num"><div>
                                <span class="money">{{ $money($sum['paid']) }} CDF</span>
                                @if ($sum['penalties'] > 0) <span class="la-sub la-warn">{{ __('la_penalties_left', ['amount' => $money($sum['penalties'])]) }}</span> @endif
                            </div></td>
                            <td data-label="{{ __('lo_completed_on') }}">{{ ($loan->completed_on ? \Carbon\Carbon::parse($loan->completed_on) : $loan->updated_at)->translatedFormat('d M Y') }}</td>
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
