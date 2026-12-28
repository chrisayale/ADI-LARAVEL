@extends('layouts.app')

@section('title', $loan->application_number . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')
@include('partials.detail-styles')
@include('admin.loans.partials.record-styles')

@php
    $running = in_array($loan->status, \App\Models\LoanApplication::RUNNING, true);
    $collects = $running && $sums['remaining'] > 0 && $loan->treasurer_id === auth()->id();
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('mb_loan_title', ['number' => $loan->application_number]) }}</h1><p>{{ $loan->user?->name ?? __('ad_deleted') }} · {{ $loan->user?->membership_number }} · {{ translate_status($loan->status) }}</p></div>
        <div class="sd-actions">
            @if ($collects)<a class="sd-btn" href="{{ route('treasurer.repayments.collect', ['user_id' => $loan->user_id]) }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('pc_collect') }}</a>@endif
            <a class="sd-btn light" href="{{ route('treasurer.loans.assigned') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('tz_loans_title') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('cp_due_now') => [$running ? $owed['due'] : 0, 'CDF'],
        __('la_left') => [$sums['remaining'], 'CDF'],
        __('rp_penalty') => [$sums['penalties'], 'CDF'],
        __('la_repaid') => [$sums['paid'], 'CDF'],
    ]])

    <div class="fm">
        <div>
            @if ($loan->repayments->isNotEmpty())@include('admin.loans.partials.schedule')@endif
            <section class="sd-box">
                <h2>{{ __('tz_payments') }}</h2>
                @if ($payments->isEmpty())<p class="sd-done">{{ __('ls_no_payments') }}</p>
                @else
                    <table class="la-table">
                        <thead><tr><th>{{ __('ph_when') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('ph_method') }}</th><th>{{ __('ph_by') }}</th><th>{{ __('receipt') }}</th></tr></thead>
                        <tbody>
                            @foreach ($payments as $line)
                                <tr>
                                    <td data-label="{{ __('ph_when') }}"><strong>{{ $line->payment_date?->format('d/m/Y') }}</strong></td>
                                    <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ format_amount($line->amount) }} CDF</strong></td>
                                    <td data-label="{{ __('ph_method') }}">{{ __($line->payment_method) }}</td>
                                    <td data-label="{{ __('ph_by') }}">{{ $line->recorder?->name ?? '-' }}</td>
                                    <td data-label="{{ __('receipt') }}">@if ($line->recorded_by === auth()->id())<a href="{{ route('treasurer.repayments.receipt', $line) }}">{{ $line->receipt_number }}</a>@else{{ $line->receipt_number }}@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
            @include('partials.loan-surplus')
            @include('admin.loans.partials.request-facts')
        </div>
        <aside class="fm-side">
            <section class="sd-box">
                <h2>{{ __('ad_member') }}</h2>
                <p>{{ $loan->user?->name ?? __('ad_deleted') }}<span class="la-sub">{{ $loan->user?->zone?->name }}</span></p>
                @if ($loan->user)@include('collector.partials.tel', ['person' => $loan->user])@endif
            </section>
            @include('admin.loans.partials.path')
        </aside>
    </div>
</div>
@endsection
