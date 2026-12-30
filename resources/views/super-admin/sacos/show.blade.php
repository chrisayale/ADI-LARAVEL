@extends('layouts.app')

@section('title', $sacco->name . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.detail-styles')

@php
    // SACCOs created with the former form kept these answers in the settings only
    $value = fn (string $column, ?string $setting = null) => $sacco->$column ?? $sacco->settings[$setting ?? $column] ?? null;
    $phone = fn (?string $number) => [$number, 'tel:' . preg_replace('/[^\d+]/', '', (string) $number)];
    $mail = fn (?string $address) => [$address, "mailto:{$address}"];
    $toggle = $sacco->isActive() ? 'deactivate' : 'activate';
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ $sacco->name }}</h1>
            <p>{{ __('sd_code') }} {{ $sacco->code }} · <span @class(['sd-state', 'off' => ! $sacco->isActive()])>{{ __("sd_status_{$sacco->status}") }}</span></p>
        </div>
        <a class="sd-btn light" href="{{ route('super-admin.sacos.index') }}">{{ __('sd_all_saccos') }}</a>
    </div>

    <dl class="sd-figures">
        @foreach (['sv_members' => $members, 'sv_staff' => $staff, 'sv_zones' => $zones] as $label => $count)
            <div><dt>{{ __($label) }}</dt><dd>{{ $count }}</dd></div>
        @endforeach
        <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 22c300 22 800 10 1200-22v34H0z"/></svg>
    </dl>

    <div class="fm">
        <div>
            <section class="sd-box">
                <h2>{{ __('sr_step_sacco') }}</h2>
                @include('partials.details', ['facts' => [
                    __('official_mobile_money_number') => $phone($sacco->mobile_money),
                    __('sv_contact_email') => $mail($sacco->settings['contact_email'] ?? null),
                    __('fs_title') => collect($sacco->services())->map(fn ($service) => __("fs_{$service}"))->implode(' · '),
                    __('sv_registration') => $sacco->registration_number,
                    __('sv_currencies') => implode(' · ', array_unique([$sacco->primary_currency, $sacco->secondary_currency])),
                    __('sv_created') => $sacco->created_at?->format('d/m/Y'),
                ]])
                @if ($value('description'))<p class="dt-text">{!! nl2br(e($value('description'))) !!}</p>@endif
            </section>
            <section class="sd-box">
                <h2>{{ __('sr_step_location') }}</h2>
                @include('partials.details', ['facts' => [
                    __('province') => $value('province'),
                    __('territory_commune') => $value('territory'),
                    __('city_village_quarter') => $value('city_quartier', 'city_village'),
                    __('sv_address') => $sacco->physical_address,
                ]])
            </section>
            <section class="sd-box">
                <h2>{{ __('sc_contact') }}</h2>
                @include('partials.details', ['facts' => [
                    __('sc_contact_name') => $value('applicant_name'),
                    __('applicant_role') => $value('applicant_role'),
                    __('sc_contact_phone') => $phone($value('applicant_phone')),
                    __('email') => $mail($value('applicant_email')),
                ]])
            </section>
        </div>
        <aside class="fm-side">
            <section class="sd-box dt-side">
                <h2>{{ __('oa_title') }}</h2>
                @if ($officialUser)
                    <p>{{ $officialUser->email }}<br><span @class(['sd-state', 'off' => $officialUser->status !== 'active'])>{{ __($officialUser->status === 'active' ? 'oa_access_active' : 'oa_access_inactive') }}</span></p>
                @else
                    <p>{{ __('oa_create_intro') }}</p>
                @endif
                <a @class(['sd-btn', 'light' => $officialUser]) href="{{ route('super-admin.sacos.official-account', $sacco) }}">{{ __($officialUser ? 'sv_manage_account' : 'sd_add_admin') }}</a>
            </section>
            <section class="sd-box dt-side">
                <h2>{{ __('sv_manage') }}</h2>
                <a class="sd-btn" href="{{ route('super-admin.sacos.edit', $sacco) }}">{{ __('sv_edit') }}</a>
                <form method="POST" action="{{ route('super-admin.sacos.toggle-status', $sacco) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__("sl_confirm_{$toggle}", ['name' => $sacco->name])) }})">
                    @csrf
                    <button @class(['sd-btn light', 'danger' => $sacco->isActive()]) type="submit">{{ __("sl_{$toggle}") }}</button>
                </form>
                @if ($sourceRequest)
                    <a class="sd-btn light" href="{{ route('admin.request-sacco.show', $sourceRequest) }}">{{ __('sv_request') }}</a>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
