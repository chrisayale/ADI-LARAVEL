@extends('layouts.app')

@section('title', __('sd_create') . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.group-styles')

@php
    // Field: [label, type, required, placeholder, max length, wide]
    $sections = [
        [__('sr_step_sacco'), __('sc_sacco_intro'), [
            'name' => [__('sacco_name'), 'text', true, __('sr_name_example'), 255, true],
            'phone_number' => [__('official_mobile_money_number'), 'tel', true, '+243 990 000 000', 20, false],
            'email' => [__('sc_contact_email'), 'email', false, 'contact@exemple.cd', 255, false],
            'description' => [__('sc_description'), 'textarea', false, '', 5000, true],
        ]],
        [__('sr_step_location'), __('sr_step_location_intro'), [
            'province' => [__('province'), 'select', true, __('sr_choose'), null, true],
            'territory' => [__('territory_commune'), 'text', true, __('sr_territory_example'), 100, false],
            'city_village' => [__('city_village_quarter'), 'text', true, __('sr_city_example'), 100, false],
            'address' => [__('detailed_address_optional'), 'textarea', false, __('address_placeholder'), 255, true],
        ]],
        [__('sc_contact'), __('sc_contact_intro'), [
            'applicant_name' => [__('sc_contact_name'), 'text', true, __('sr_your_name_example'), 255, false],
            'applicant_role' => [__('applicant_role'), 'text', true, __('sr_role_example'), 100, false],
            'applicant_phone' => [__('sc_contact_phone'), 'tel', true, '+243 990 000 000', 20, false],
            'applicant_email' => [__('sc_contact_person_email'), 'email', false, 'nom@exemple.cd', 255, false],
        ]],
    ];
    $help = ['phone_number' => __('mobile_money_description') . '.'];
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('sd_create') }}</h1>
            <p>{{ __('sc_intro') }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('super-admin.sacos.index') }}">{{ __('sd_all_saccos') }}</a>
    </div>

    @if ($errors->any())
        <p class="fm-alert" role="alert">{{ __('sr_fix_errors') }}</p>
    @endif

    <form class="fm" id="sacco-form" method="POST" action="{{ route('super-admin.sacos.store') }}">
        @csrf
        <div>
            @include('partials.services-choice', ['services' => \App\Models\Sacco::SERVICES])
            @foreach ($sections as [$title, $intro, $fields])
                <section class="sd-box">
                    <h2>{{ $title }}</h2>
                    <p class="fm-intro">{{ $intro }}</p>
                    <div class="fm-grid">
                        @foreach ($fields as $name => [$label, $type, $required, $placeholder, $max, $wide])
                            @php
                                $described = trim((isset($help[$name]) ? "{$name}-help " : '') . ($errors->has($name) ? "{$name}-error" : ''));
                                $attributes = new \Illuminate\View\ComponentAttributeBag([
                                    'id' => $name, 'name' => $name, 'class' => 'fm-input', 'required' => $required, 'maxlength' => $max ?? false,
                                    'autocomplete' => 'off', 'aria-describedby' => $described ?: false, 'aria-invalid' => $errors->has($name) ? 'true' : false,
                                ]);
                            @endphp
                            <div @class(['fm-wide' => $wide])>
                                <label for="{{ $name }}">{{ $label }}@if ($required) <b aria-hidden="true">*</b>@endif</label>
                                @if ($type === 'textarea')
                                    <textarea {{ $attributes }} rows="3" placeholder="{{ $placeholder }}">{{ old($name) }}</textarea>
                                @elseif ($type === 'select')
                                    <select {{ $attributes }}>
                                        <option value="">{{ $placeholder }}</option>
                                        @foreach (config('provinces') as $province)
                                            <option value="{{ $province }}" @selected(old($name) === $province)>{{ $province }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input {{ $attributes }} type="{{ $type }}" value="{{ old($name) }}" placeholder="{{ $placeholder }}">
                                @endif
                                @isset($help[$name])<p class="fm-help" id="{{ $name }}-help">{{ $help[$name] }}</p>@endisset
                                @error($name)<p class="fm-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <div class="fm-send">
                <button class="sd-btn" type="submit">{{ __('sc_submit') }}</button>
                <a class="sd-btn light" href="{{ route('super-admin.sacos.index') }}">{{ __('cancel') }}</a>
            </div>
        </div>
        <aside class="sd-box fm-side">
            <h2>{{ __('sc_next') }}</h2>
            <ol><li>{{ __('sc_next_1') }}</li><li>{{ __('sc_next_2') }}</li><li>{{ __('sc_next_3') }}</li></ol>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
{
    const form = document.getElementById('sacco-form'), send = form.querySelector('[type=submit]');
    form.addEventListener('focusout', ({ target }) => {
        // 0990 000 000 is written the international way: +243990000000
        const digits = target.type === 'tel' ? target.value.replace(/\D/g, '') : '';
        if (/^0\d{9}$/.test(digits)) target.value = '+243' + digits.slice(1);
    });
    // One click, one SACCO
    form.addEventListener('submit', () => send.disabled = true);
    window.addEventListener('pageshow', () => send.disabled = false);
}
</script>
@endpush
