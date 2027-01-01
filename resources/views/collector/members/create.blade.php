@extends('layouts.app')

@section('title', __('cp_add') . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')
@include('partials.person-form-styles')

@php $way = old('auth_method') === 'password' ? 'password' : 'pin'; @endphp

@push('styles')
<style>
    .fm fieldset { min-width: 0; } .fm fieldset[hidden] { display: none; } .fm .pn-code { margin-top: 20px; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('cp_add') }}</h1><p>{{ __('cp_new_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('collector.members.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
    </div>

    @if ($errors->any())<p class="fm-alert" role="alert">{{ __('pn_all_errors') }}</p>@endif

    @if ($zones->isEmpty())
        @include('collector.partials.no-zone')
    @else
        <form class="fm" id="member-form" method="POST" action="{{ route('collector.members.store') }}">
            @csrf
            <div>
                <section class="sd-box">
                    <h2 style="margin-bottom: 20px">{{ __('ad_member') }}</h2>
                    <div class="fm-grid">
                        <x-field name="name" :label="__('full_name')" wide required autofocus maxlength="255" autocomplete="off" />
                        <x-field name="phone_number" type="tel" :label="__('phone_number')" :help="__('pn_phone_help')" required maxlength="30" autocomplete="off" />
                        <x-field name="zone_id" :label="__('zone')" required :value="$zones->count() === 1 ? $zones->first()->id : null" :blank="$zones->count() === 1 ? null : __('select_zone')" :options="$zones->pluck('name', 'id')" />
                        @include('partials.activity-field', ['current' => null, 'needed' => true])
                        <x-field name="birth_date" type="date" :label="__('birth_date')" :max="today()->subDay()->toDateString()" />
                    </div>
                </section>

                <section class="sd-box">
                    <h2>{{ __('pn_sign_in') }}</h2>
                    <p class="fm-intro" id="way-help">{{ __('pn_sign_in_new') }}</p>
                    <div class="fm-choice" role="radiogroup" aria-describedby="way-help" aria-label="{{ __('pn_sign_in') }}">
                        @foreach (['pin' => 'pn_by_pin', 'password' => 'pn_by_password'] as $name => $label)<label class="fm-option"><input type="radio" name="auth_method" value="{{ $name }}" @checked($way === $name)>{{ __($label) }}</label>@endforeach
                    </div>
                    @foreach (['pin' => ['pin_code', 'pin_code_hint', 'confirm_pin', ['maxlength' => 4, 'inputmode' => 'numeric', 'pattern' => '[0-9]{4}']], 'password' => ['password', 'password_min_chars', 'confirm_password', ['minlength' => 8]]] as $name => [$label, $help, $again, $limits])
                        @php $limits = new \Illuminate\View\ComponentAttributeBag($limits + ['required' => true, 'autocomplete' => 'new-password']); @endphp
                        <fieldset class="pn-code" data-way="{{ $name }}" @if ($way !== $name) hidden disabled @endif><div class="fm-grid">
                            <x-field :name="$name" type="password" :label="__($label)" :help="__($help)" :attributes="$limits" />
                            <x-field name="{{ $name }}_confirmation" type="password" :label="__($again)" :attributes="$limits" />
                        </div></fieldset>
                    @endforeach
                    <label class="pe-show"><input type="checkbox" id="pe-show">{{ __('pn_show') }}</label>
                </section>

                <section class="sd-box">
                    <h2>{{ __('cp_optional_part') }}</h2>
                    <p class="fm-intro">{{ __('cp_optional_text') }}</p>
                    <div class="fm-grid">
                        <x-field name="gender" :label="__('gender')" :blank="__('select_gender')" :options="['male' => __('male'), 'female' => __('female'), 'other' => __('other')]" />
                        <x-field name="id_document_type" :label="__('cp_doc_type')" :blank="__('select_document_type')" :options="['cnip' => __('cnip'), 'passport' => __('passport'), 'permit' => __('driving_permit')]" />
                        <x-field name="id_document_number" :label="__('cp_doc_number')" maxlength="50" autocomplete="off" />
                        <x-field name="address" type="textarea" :label="__('physical_address')" wide maxlength="500" />
                        <x-field name="email" type="email" :label="__('email_address')" :help="__('pn_email_help')" wide maxlength="255" autocomplete="off" />
                    </div>
                </section>

                <div class="fm-send">
                    <button class="sd-btn" type="submit">{{ __('pn_create') }}</button>
                    <a class="sd-btn light" href="{{ route('collector.members.index') }}">{{ __('cancel') }}</a>
                </div>
            </div>
            <aside class="sd-box fm-side">
                <h2>{{ __('cp_after') }}</h2>
                <ol>@foreach ([1, 2, 3] as $step)<li>{{ __("cp_after_{$step}") }}</li>@endforeach</ol>
            </aside>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('member-form');
    if (!form) return;
    const $ = (id) => document.getElementById(id), different = {{ Js::from(__('pn_different')) }};

    // Only the fields of the chosen way to sign in
    form.addEventListener('change', (event) => {
        if (event.target.name === 'auth_method') form.querySelectorAll('[data-way]').forEach((part) => { part.hidden = part.disabled = part.dataset.way !== event.target.value; });
    });
    // 0970 000 001 becomes +243970000001
    $('phone_number').addEventListener('change', (event) => {
        const local = event.target.value.replace(/[^\d+]/g, '').match(/^(?:\+243|00243|243|0)?([1-9]\d{8})$/);
        if (local) event.target.value = '+243' + local[1];
    });
    ['password', 'pin'].forEach((name) => {
        const code = $(name), again = $(name + '_confirmation');
        [code, again].forEach((input) => input.addEventListener('input', () => again.setCustomValidity(again.value && again.value !== code.value ? different : '')));
        $('pe-show').addEventListener('change', (event) => { code.type = again.type = event.target.checked ? 'text' : 'password'; });
    });
    form.addEventListener('submit', () => { form.querySelector('[type=submit]').disabled = true; }); // never create it twice
    window.addEventListener('pageshow', () => { form.querySelector('[type=submit]').disabled = false; });
    form.querySelector('[aria-invalid]')?.focus();
})();
</script>
@endpush
