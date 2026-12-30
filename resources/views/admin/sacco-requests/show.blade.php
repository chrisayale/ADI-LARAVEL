@extends('layouts.app')

@section('title', $requestSacco->name . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.detail-styles')

@php
    $phone = fn (?string $number) => [$number, 'tel:' . preg_replace('/[^\d+]/', '', (string) $number)];
    $mail = fn (?string $address) => [$address, "mailto:{$address}"];
    $status = $requestSacco->status;
    $sacco = $status === 'approved' ? $requestSacco->sacco : null;
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ $requestSacco->name }}</h1>
            <p><span @class(['sd-state', 'pending' => $status === 'pending', 'off' => $status === 'rejected'])>{{ __("rq_status_{$status}") }}</span> · {{ __('rv_received', ['date' => $requestSacco->created_at->format('d/m/Y H:i')]) }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('admin.request-sacco.index') }}">{{ __('sd_all_requests') }}</a>
    </div>

    @include('partials.official-credentials')
    @include('admin.sacco-requests.same-name')

    <div class="fm">
        <div>
            <section class="sd-box">
                <h2>{{ __('sr_step_sacco') }}</h2>
                @include('partials.details', ['facts' => [
                    __('official_mobile_money_number') => $phone($requestSacco->phone_number),
                    __('sv_contact_email') => $mail($requestSacco->email),
                    __('fs_title') => collect($requestSacco->services)->map(fn ($service) => __("fs_{$service}"))->implode(' · '),
                ] + ($requestSacco->member_count ? [__('rv_member_count') => $requestSacco->member_count] : [])])
                @if ($requestSacco->description)<p class="dt-text">{!! nl2br(e($requestSacco->description)) !!}</p>@endif
            </section>
            <section class="sd-box">
                <h2>{{ __('sr_step_location') }}</h2>
                @include('partials.details', ['facts' => [
                    __('province') => $requestSacco->province,
                    __('territory_commune') => $requestSacco->territory,
                    __('city_village_quarter') => $requestSacco->city_village,
                    __('sv_address') => $requestSacco->address,
                ] + (isset($requestSacco->latitude, $requestSacco->longitude) ? [__('rv_gps') => "{$requestSacco->latitude}, {$requestSacco->longitude}"] : [])])
            </section>
            <section class="sd-box">
                <h2>{{ __('rv_applicant') }}</h2>
                @include('partials.details', ['facts' => [
                    __('sc_contact_name') => $requestSacco->applicant_name,
                    __('applicant_role') => $requestSacco->applicant_role,
                    __('sc_contact_phone') => $phone($requestSacco->applicant_phone),
                    __('email') => $mail($requestSacco->applicant_email),
                ]])
            </section>
        </div>
        <aside class="fm-side">
            <section class="sd-box dt-side">
                <h2>{{ __('rv_decision') }}</h2>
                @if ($status === 'pending')
                    <p>{{ __($requestSacco->isIncomplete() ? 'rv_incomplete_text' : 'rv_decision_text') }}</p>
                    <a class="sd-btn" href="{{ route('admin.request-sacco.approve', $requestSacco) }}">{{ __('rv_approve') }}</a>
                    <a class="sd-btn light danger" href="{{ route('admin.request-sacco.reject', $requestSacco) }}">{{ __('rv_reject') }}</a>
                @else
                    @include('partials.details', ['facts' => array_filter([
                        __('rv_reviewed') => $requestSacco->reviewed_at?->format('d/m/Y H:i'),
                        __('rv_reviewer') => $requestSacco->reviewer?->name,
                        __('rv_reason') => $status === 'rejected' ? $requestSacco->rejection_reason : null,
                        __('sd_code') => $sacco?->code,
                    ])])
                    <p>{{ __(match (true) { $requestSacco->requested_from !== null => 'rv_told_whatsapp', $requestSacco->requested_by !== null => 'rv_told', default => 'rv_tell' }, ['phone' => $requestSacco->applicant_phone]) }}</p>
                    @if ($sacco)
                        <a class="sd-btn" href="{{ route('super-admin.sacos.show', $sacco) }}">{{ __('rv_open_sacco') }}</a>
                        <a class="sd-btn light" href="{{ route('super-admin.sacos.official-account', $sacco) }}">{{ __('oa_title') }}</a>
                    @endif
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
