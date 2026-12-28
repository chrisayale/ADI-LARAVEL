@extends('layouts.app')

@php
    $area ??= 'admin'; // or "treasurer", who only reads
    $office = $area === 'admin';
    $in = $saving->transaction_type === 'deposit';
    $waiting = $saving->status === 'pending';
    $short = $waiting && $after < 0;
    $amount = [$saving->amount, 'CDF', 'exact' => true];
@endphp

@section('title', $saving->transaction_number . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')
@include('partials.detail-styles')
@include('admin.loans.partials.record-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __($in ? 'tz_deposit_of' : 'tz_withdrawal_of', ['name' => $saving->user?->name ?? __('ad_deleted')]) }}</h1><p>{{ $saving->transaction_date->format('d/m/Y') }} · {{ translate_status($saving->status) }}</p></div>
        <div class="sd-actions">
            @if ($saving->status === 'approved' && $saving->receipt_number)<a class="sd-btn" href="{{ route("{$area}.savings.print-receipt", $saving) }}"><i class="fas fa-print" aria-hidden="true"></i>{{ __('receipt') }}</a>@endif
            <a class="sd-btn light" href="{{ route($office ? 'admin.savings.index' : 'treasurer.savings.transactions') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('sn_back') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => $saving->status === 'rejected' ? [__($in ? 'sn_deposit' : 'sn_withdrawal') => $amount] : [
        __($waiting ? 'sn_now' : 'tz_before') => [$before, 'CDF', 'exact' => true],
        __($in ? 'sn_deposit' : 'sn_withdrawal') => $amount,
        __($waiting ? 'nt_if_approved' : 'sv_after') => [$after, 'CDF', 'exact' => true],
    ]])

    @if ($waiting && $office)
        <section class="sd-box ls-next">
            <h2>{{ __('nt_decide') }}</h2>
            <p>{{ __($short ? 'sn_short' : 'nt_decide_text') }}</p>
            <div class="sd-actions">
                @unless ($short)<form method="POST" action="{{ route('admin.savings.approve', $saving) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('sv_sure', ['amount' => format_amount($saving->amount), 'name' => $saving->user?->name])) }})">@csrf<button type="submit" class="sd-btn"><i class="fas fa-check" aria-hidden="true"></i>{{ __('sv_approve') }}</button></form>@endunless
                <button type="button" class="sd-btn light danger" data-bs-toggle="modal" data-bs-target="#refuse">{{ __('tz_refuse') }}</button>
            </div>
        </section>
    @endif

    <section class="sd-box">
        <h2>{{ __('tz_details') }}</h2>
        @include('partials.details', ['facts' => array_filter([
            __('ad_member') => $office && $saving->user ? [$saving->user->name, route('admin.users.show', $saving->user)] : ($saving->user?->name ?? __('ad_deleted')),
            __('ad_number') => $saving->user?->membership_number,
            __('zone') => $saving->user?->zone?->name,
            __('receipt_number') => $saving->receipt_number,
            __('transaction_number') => $saving->transaction_number,
            __('recorded_by') => $saving->recorder?->name,
            __('tz_recorded_at') => $saving->created_at->format('d/m/Y H:i'),
        ]) + [__('sn_notes') => $saving->notes]])
    </section>

    <section class="sd-box">
        <h2>{{ __('nt_others') }}</h2>
        @if ($recent->isEmpty())<p class="sd-done">{{ __('nt_others_none') }}</p>
        @else @include('admin.savings.recent') @endif
    </section>
</div>

@if ($waiting && $office)
<div class="modal fade ul-modal" id="refuse" tabindex="-1" aria-labelledby="refuse-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('admin.savings.reject', $saving) }}">
            @csrf
            <div class="modal-header"><h2 id="refuse-title">{{ __('nt_refuse_title') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button></div>
            <div class="modal-body">
                <p>{{ __('nt_refuse_text') }}</p>
                <label for="rejection_reason">{{ __('tz_reason') }}</label>
                <textarea class="fm-input" id="rejection_reason" name="rejection_reason" maxlength="500" rows="3" required>{{ old('rejection_reason') }}</textarea>
            </div>
            <div class="modal-footer"><button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button><button type="submit" class="sd-btn danger">{{ __('tz_refuse') }}</button></div>
        </form>
    </div>
</div>
@endif
@endsection
