@extends('layouts.app')

@php $in = $saving->transaction_type === 'deposit'; $before = $saving->balance_after - ($in ? 1 : -1) * $saving->amount; @endphp

@section('title', $saving->transaction_number . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')
@include('partials.detail-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __($in ? 'tz_deposit_of' : 'tz_withdrawal_of', ['name' => $saving->user?->name ?? __('ad_deleted')]) }}</h1><p>{{ $saving->transaction_date->format('d/m/Y') }} · {{ translate_status($saving->status) }}</p></div>
        <div class="sd-actions">
            @if ($saving->receipt_number)<a class="sd-btn" href="{{ route('treasurer.savings.print-receipt', $saving) }}"><i class="fas fa-print" aria-hidden="true"></i>{{ __('receipt') }}</a>@endif
            <a class="sd-btn light" href="{{ route('treasurer.savings.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('sv_add') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('tz_before') => [$before, 'CDF'],
        __($in ? 'sn_deposit' : 'sn_withdrawal') => [$saving->amount, 'CDF'],
        __('sv_after') => [$saving->balance_after, 'CDF'],
    ]])

    <section class="sd-box">
        <h2>{{ __('tz_details') }}</h2>
        @include('partials.details', ['facts' => [
            __('ad_member') => $saving->user?->name,
            __('ad_number') => $saving->user?->membership_number,
            __('receipt_number') => $saving->receipt_number,
            __('transaction_number') => $saving->transaction_number,
            __('recorded_by') => $saving->recorder?->name,
            __('tz_recorded_at') => $saving->created_at->format('d/m/Y H:i'),
            __('sn_notes') => $saving->notes,
        ]])
    </section>
    <a class="sd-btn light" href="{{ route('treasurer.savings.transactions') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('sn_back') }}</a>
</div>
@endsection
