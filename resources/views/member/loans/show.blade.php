@extends('layouts.app')

@section('title', $loan->application_number . ' - ADI-digital')

@include('member.partials.styles')
@include('partials.form-styles')
@include('partials.detail-styles')
@include('admin.loans.partials.record-styles')

@php
    $granted = in_array($loan->status, \App\Models\LoanApplication::GRANTED, true);
    $scheduled = $granted && $loan->status !== 'approved' && $loan->repayments->isNotEmpty();
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __($granted ? 'mb_loan_title' : 'mb_request_title', ['number' => $loan->application_number]) }}</h1><p>@include('member.partials.state') · {{ $loan->created_at->format('d/m/Y') }}</p></div>
        <a class="sd-btn light" href="{{ route($granted ? 'member.loans.my-loans' : 'member.loans.applications') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __($granted ? 'my_loans' : 'my_applications') }}</a>
    </div>

    <div class="fm">
        <div>
            <section @class(['sd-box ls-next', 'mb-box-late' => $owed['late_days'] > 0 || $loan->status === 'rejected'])>
                <h2>{{ __('mb_now') }}</h2>
                @if ($scheduled) @include('member.partials.numbers') @endif
                <p style="margin: 14px 0 0">@include('member.partials.message', ['owed' => $scheduled ? $owed : null])</p>
                @if ($scheduled || $loan->incomplete)
                    <div class="sd-actions" style="margin-top: 16px"><a class="sd-btn" href="{{ $scheduled ? route('member.loans.repayment-schedule', $loan) : route('member.loans.apply') }}">{{ __($scheduled ? 'ls_schedule' : 'lr_complete') }}</a></div>
                @endif
            </section>

            @if ($scheduled)
                <section class="sd-box">
                    <h2>{{ __('mb_my_payments') }}</h2>
                    @if ($payments->isEmpty())<p class="sd-done">{{ __('ls_no_payments') }}</p>
                    @else
                        <table class="la-table">
                            <thead><tr><th>{{ __('ph_when') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('ph_method') }}</th><th>{{ __('receipt') }}</th></tr></thead>
                            <tbody>
                                @foreach ($payments as $line)
                                    <tr>
                                        <td data-label="{{ __('ph_when') }}"><strong>{{ $line->payment_date?->format('d/m/Y') }}</strong></td>
                                        <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ format_amount($line->amount) }} CDF</strong></td>
                                        <td data-label="{{ __('ph_method') }}">{{ __($line->payment_method) }}</td>
                                        <td data-label="{{ __('receipt') }}">{{ $line->receipt_number }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
                @include('partials.loan-surplus')
            @endif

            @include('admin.loans.partials.request-facts')
        </div>
        <aside class="fm-side">@include('admin.loans.partials.path', ['names' => false])</aside>
    </div>
</div>
@endsection
