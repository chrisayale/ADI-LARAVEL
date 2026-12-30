@extends('layouts.app')

@section('title', __('sv_edit') . ' - ' . $sacco->name)

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.group-styles')

@php
    $value = fn (string $column, ?string $setting = null) => $sacco->$column ?? $sacco->settings[$setting ?? $column] ?? null;
    $currencies = array_combine($currencies, array_map(fn ($code) => trans()->has("sv_currency_{$code}") ? __("sv_currency_{$code}") . " ({$code})" : $code, $currencies));
    $provinces = array_combine($provinces, $provinces);

    // Field: [label, type or options, current value, max length, wide]
    $sections = [
        [__('sr_step_sacco'), [
            'name' => [__('sacco_name'), 'text', $sacco->name, 255, true],
            'mobile_money' => [__('official_mobile_money_number'), 'tel', $sacco->mobile_money, 20, false],
            'contact_email' => [__('sc_contact_email'), 'email', $sacco->settings['contact_email'] ?? null, 255, false],
            'registration_number' => [__('sv_registration_optional'), 'text', $sacco->registration_number, 100, true],
            'description' => [__('sc_description'), 'textarea', $value('description'), 5000, true],
        ]],
        [__('sr_step_location'), [
            'province' => [__('province'), $provinces, $value('province'), null, true],
            'territory' => [__('territory_commune'), 'text', $value('territory'), 100, false],
            'city_quartier' => [__('city_village_quarter'), 'text', $value('city_quartier', 'city_village'), 100, false],
            'physical_address' => [__('detailed_address_optional'), 'textarea', $sacco->physical_address, 255, true],
        ]],
        [__('sc_contact'), [
            'applicant_name' => [__('sc_contact_name'), 'text', $value('applicant_name'), 255, false],
            'applicant_role' => [__('applicant_role'), 'text', $value('applicant_role'), 100, false],
            'applicant_phone' => [__('sc_contact_phone'), 'tel', $value('applicant_phone'), 20, false],
            'applicant_email' => [__('sc_contact_person_email'), 'email', $value('applicant_email'), 255, false],
        ]],
        [__('sv_currencies'), [
            'primary_currency' => [__('sv_primary_currency'), $currencies, $sacco->primary_currency, null, false],
            'secondary_currency' => [__('sv_secondary_currency'), $currencies, $sacco->secondary_currency, null, false],
        ]],
    ];
    $required = ['name', 'primary_currency', 'secondary_currency'];
    $help = ['mobile_money' => __('mobile_money_description') . '.', 'primary_currency' => __('sv_currency_help')];
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('sv_edit') }}</h1>
            <p>{{ $sacco->name }} · {{ $sacco->code }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('super-admin.sacos.show', $sacco) }}">{{ __('sv_back') }}</a>
    </div>

    @if ($errors->any())
        <p class="fm-alert" role="alert">{{ __('sr_fix_errors') }}</p>
    @endif

    <form class="fm" id="sacco-form" method="POST" action="{{ route('super-admin.sacos.update', $sacco) }}">
        @csrf
        @method('PUT')
        <div>
            @include('partials.services-choice', ['services' => \App\Models\Sacco::SERVICES, 'current' => $sacco->services()])
            @foreach ($sections as [$title, $fields])
                <section class="sd-box">
                    <h2 style="margin-bottom: 20px">{{ $title }}</h2>
                    <div class="fm-grid">
                        @foreach ($fields as $name => [$label, $type, $current, $max, $wide])
                            @php
                                $needed = in_array($name, $required, true);
                                $current = old($name, $current);
                                $described = trim((isset($help[$name]) ? "{$name}-help " : '') . ($errors->has($name) ? "{$name}-error" : ''));
                                $attributes = new \Illuminate\View\ComponentAttributeBag([
                                    'id' => $name, 'name' => $name, 'class' => 'fm-input', 'required' => $needed, 'maxlength' => $max ?? false,
                                    'autocomplete' => 'off', 'aria-describedby' => $described ?: false, 'aria-invalid' => $errors->has($name) ? 'true' : false,
                                ]);
                            @endphp
                            <div @class(['fm-wide' => $wide])>
                                <label for="{{ $name }}">{{ $label }}@if ($needed) <b aria-hidden="true">*</b>@endif</label>
                                @if (is_array($type))
                                    <select {{ $attributes }}>
                                        @unless ($needed)<option value="">{{ __('sr_choose') }}</option>@endunless
                                        @foreach ($type as $option => $text)
                                            <option value="{{ $option }}" @selected($current === $option)>{{ $text }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($type === 'textarea')
                                    <textarea {{ $attributes }} rows="3">{{ $current }}</textarea>
                                @else
                                    <input {{ $attributes }} type="{{ $type }}" value="{{ $current }}">
                                @endif
                                @isset($help[$name])<p class="fm-help" id="{{ $name }}-help">{{ $help[$name] }}</p>@endisset
                                @error($name)<p class="fm-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <section class="sd-box">
                <fieldset>
                    <legend><h2>{{ __('sd_status') }}</h2></legend>
                    <p class="fm-intro">{{ __('sv_status_help') }}</p>
                    <div class="fm-choice">
                        @foreach (['active', 'inactive', 'suspended'] as $state)
                            <label class="fm-option"><input type="radio" name="status" value="{{ $state }}" required @checked(old('status', $sacco->status) === $state)>{{ __("sd_status_{$state}") }}</label>
                        @endforeach
                    </div>
                    @error('status')<p class="fm-error">{{ $message }}</p>@enderror
                </fieldset>
            </section>
            <div class="fm-send">
                <button class="sd-btn" type="submit">{{ __('oa_save') }}</button>
                <a class="sd-btn light" href="{{ route('super-admin.sacos.show', $sacco) }}">{{ __('cancel') }}</a>
            </div>
        </div>
        <aside class="sd-box fm-side">
            <h2>{{ __('sv_fixed') }}</h2>
            <p class="fm-help">{{ __('sv_fixed_code', ['code' => $sacco->code]) }}</p>
            <p class="fm-help">{{ __('sv_fixed_account') }}</p>
            <a class="sd-btn light" style="margin-top: 16px" href="{{ route('super-admin.sacos.official-account', $sacco) }}">{{ __('oa_title') }}</a>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('sacco-form').addEventListener('focusout', ({ target }) => {
        // 0990 000 000 is written the international way: +243990000000
        const digits = target.type === 'tel' ? target.value.replace(/\D/g, '') : '';
        if (/^0\d{9}$/.test(digits)) target.value = '+243' + digits.slice(1);
    });
</script>
@endpush
