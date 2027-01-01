@extends('layouts.app')

@php
    // $person: null for a new account; $kind: the role that decides which fields are shown; $roles: the roles to choose from
    $isRequest = (bool) $person?->isMembershipRequest();
    $title = $person ? __('pn_edit', ['name' => $person->name]) : __($kind === 'collector' && ! $roles ? 'pn_new_collector' : 'pn_new_user');
    $kind = $roles ? (in_array(old('role'), $roles, true) ? old('role') : $kind) : $kind;
    $way = in_array(old('auth_method'), ['password', 'pin'], true) ? old('auth_method') : ($person?->pin_code ? 'pin' : 'password');
    $chosen = array_map('strval', (array) old('zones', $person || ! $roles ? $given : []));
    $zoneName = fn ($zone) => $zone->is_active ? $zone->name : __('pn_closed', ['name' => $zone->name]);
    $initials = collect(preg_split('/[\s\-]+/u', trim((string) $person?->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    // Shown for these roles only; hidden fields are not sent
    $only = fn (string ...$names) => new \Illuminate\Support\HtmlString('data-for="' . implode(' ', $names) . '"' . (in_array($kind, $names, true) ? '' : ' hidden disabled'));
@endphp

@section('title', $title . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.photo-styles')
@include('partials.person-form-styles')
@include('partials.detail-styles')

@push('styles')
<style>
    .fm fieldset { min-width: 0; }
    .fm fieldset[hidden] { display: none; }
    .pn-zones { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; }
    .pn-zones .fm-option { min-width: 0; }
    .fm .pn-code { margin-top: 20px; }
    .fm .pf-photo b { color: #fff; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ $title }}</h1><p>{{ __('pn_new_text') }}</p></div>
        <a class="sd-btn light" href="{{ $back }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __($person ? 'back_to_profile' : 'back_to_list') }}</a>
    </div>

    @if ($errors->any())<p class="fm-alert" role="alert">{{ __('pn_all_errors') }}</p>@endif
    @if ($isRequest)
        <div class="dt-note" role="status"><strong>{{ __('jr_title') }}</strong><br>{{ __('jr_text') }}
            @if ($person->requested_from !== $person->phone_number)<br>{{ __('wa_join_other_phone', ['phone' => $person->requested_from]) }}@endif
        </div>
    @endif

    <form class="fm" id="person-form" method="POST" action="{{ $action }}" enctype="multipart/form-data">
        @csrf
        @if ($person) @method('PUT') @endif
        <div>
            @if ($roles)
                <fieldset><section class="sd-box">
                    <h2 id="role-title" style="margin-bottom: 16px">{{ __('pn_role') }}</h2>
                    <div class="fm-choice" role="radiogroup" aria-labelledby="role-title">
                        @foreach ($roles as $role)<label class="fm-option"><input type="radio" name="role" value="{{ $role }}" @checked($role === $kind)>{{ __($role) }}</label>@endforeach
                    </div>
                    <fieldset {{ $only('boss') }}><p class="fm-help">{{ __('bs_help') }}</p></fieldset>
                    @error('role')<p class="fm-error">{{ $message }}</p>@enderror
                </section></fieldset>
            @endif

            <section class="sd-box">
                <h2 style="margin-bottom: 20px">{{ __('personal_information') }}</h2>
                <div class="fm-grid">
                    <x-field name="name" :label="__('full_name')" :value="$person?->name" wide required maxlength="255" autocomplete="off" />
                    <x-field name="phone_number" type="tel" :label="__('phone_number')" :value="$person?->phone_number" :help="__('pn_phone_help')" required maxlength="30" autocomplete="off" />
                    <x-field name="gender" :label="__('gender')" :value="$person?->gender" :blank="__('select_gender')" :options="['male' => __('male'), 'female' => __('female'), 'other' => __('other')]" />
                    <x-field name="national_id" :label="__('national_id_passport')" :value="$person?->national_id" required maxlength="255" autocomplete="off" />
                    <x-field name="email" type="email" :label="__('email_address')" :value="$person?->email" :help="$person ? null : __('pn_email_help')" maxlength="255" autocomplete="off" />
                    <x-field name="address" type="textarea" :label="__('physical_address')" :value="$person?->address" wide required />
                </div>
            </section>

            <fieldset {{ $only('member') }}><section class="sd-box">
                <h2 style="margin-bottom: 20px">{{ __('membership_information') }}</h2>
                <div class="fm-grid">
                    <x-field name="zone_id" :label="__('zone')" :value="$given[0] ?? null" :blank="__('select_zone')" :options="$zones->mapWithKeys(fn ($zone) => [$zone->id => $zoneName($zone)])" wide />
                    <x-field name="membership_number" :label="__('membership_number')" :value="$person?->membership_number" :help="$person?->membership_number ? null : __('pn_number_help')" maxlength="255" autocomplete="off" />
                    <x-field name="membership_date" type="date" :label="__('membership_date')" :value="$person ? $person->membership_date?->format('Y-m-d') : today()->toDateString()" />
                    @include('partials.activity-field', ['current' => $person?->activity, 'needed' => ! $person || $isRequest])
                    <x-field name="birth_date" type="date" :label="__('birth_date')" :value="$person?->birth_date?->format('Y-m-d')" :max="today()->subDay()->toDateString()" />
                </div>
                <p class="fm-help"><a href="{{ route('admin.activities.edit') }}">{{ __('biz_manage') }}</a></p>
            </section></fieldset>

            <fieldset {{ $only('collector') }}><section class="sd-box" id="zones">
                <h2>{{ __('assigned_collection_zones') }}</h2>
                <p class="fm-intro">{{ __('pn_zones_text') }}</p>
                <div class="pn-zones">
                    @foreach ($zones as $zone)<label class="fm-option"><input type="checkbox" name="zones[]" value="{{ $zone->id }}" @checked(in_array((string) $zone->id, $chosen, true))>{{ $zoneName($zone) }}</label>@endforeach
                </div>
                @if ($errors->has('zones') || $errors->has('zones.*'))<p class="fm-error" role="alert">{{ $errors->first('zones') ?: $errors->first('zones.*') }}</p>@endif
            </section></fieldset>

            <fieldset {{ $only('collector', 'treasurer') }}><section class="sd-box">
                <h2 style="margin-bottom: 20px">{{ __('employment_information') }}</h2>
                <div class="fm-grid">
                    <x-field name="position" :label="__('position_title')" :value="$person?->position" wide maxlength="255" autocomplete="off" />
                    <x-field name="employee_id" :label="__('employee_id')" :value="$person?->employee_id" :help="$person?->employee_id ? null : __('pn_number_help')" maxlength="255" autocomplete="off" />
                    <x-field name="employment_date" type="date" :label="__('employment_date')" :value="$person ? $person->employment_date?->format('Y-m-d') : today()->toDateString()" />
                </div>
            </section></fieldset>

            <section class="sd-box">
                <h2>{{ __('next_of_kin_information') }}</h2>
                <p class="fm-intro">{{ __('tip_next_of_kin') }}</p>
                <div class="fm-grid">
                    <x-field name="next_of_kin_name" :label="__('next_of_kin_name')" :value="$person?->next_of_kin_name" wide required maxlength="255" autocomplete="off" />
                    <x-field name="next_of_kin_phone" type="tel" :label="__('next_of_kin_phone')" :value="$person?->next_of_kin_phone" required maxlength="30" autocomplete="off" />
                    <x-field name="next_of_kin_relationship" :label="__('relationship')" :value="$person?->next_of_kin_relationship" required maxlength="100" autocomplete="off" />
                </div>
            </section>

            <section class="sd-box">
                <h2>{{ __('pn_sign_in') }}</h2>
                <p class="fm-intro" id="way-help">{{ __($person ? 'pn_sign_in_edit' : 'pn_sign_in_new') }}</p>
                <div class="fm-choice" role="radiogroup" aria-describedby="way-help" aria-label="{{ __('pn_sign_in') }}">
                    @foreach (['password' => 'pn_by_password', 'pin' => 'pn_by_pin'] as $name => $label)<label class="fm-option"><input type="radio" name="auth_method" value="{{ $name }}" @checked($way === $name)>{{ __($label) }}</label>@endforeach
                </div>
                @foreach (['password' => ['password', 'password_min_chars', 'confirm_password', ['minlength' => 8]], 'pin' => ['pin_code', 'pin_code_hint', 'confirm_pin', ['maxlength' => 4, 'inputmode' => 'numeric', 'pattern' => '[0-9]{4}']]] as $name => [$label, $help, $again, $limits])
                    {{-- Needed for a new account, and to change the way to sign in --}}
                    @php $needed = ! $person || ($name === 'pin' ? ! $person->pin_code : (bool) $person->pin_code); $limits = new \Illuminate\View\ComponentAttributeBag($limits + ['required' => $needed, 'autocomplete' => 'new-password']); @endphp
                    <fieldset class="pn-code" data-way="{{ $name }}" @if ($way !== $name) hidden disabled @endif><div class="fm-grid">
                        <x-field :name="$name" type="password" :label="__($label)" :help="__($help)" :attributes="$limits" />
                        <x-field name="{{ $name }}_confirmation" type="password" :label="__($again)" :attributes="$limits" />
                    </div></fieldset>
                @endforeach
                <label class="pe-show"><input type="checkbox" id="pe-show">{{ __('pn_show') }}</label>
                <div class="fm-grid pn-code">
                    <x-field name="status" :label="__('account_status')" :value="$isRequest ? 'active' : ($person?->status ?? 'active')" required
                        :options="collect($person ? ['active', 'pending', 'inactive', 'suspended'] : ['active', 'pending', 'inactive'])->mapWithKeys(fn ($status) => [$status => translate_status($status)])" />
                </div>
            </section>

            <div class="fm-send">
                <button class="sd-btn" type="submit">{{ __($person ? 'pn_save' : 'pn_create') }}</button>
                <a class="sd-btn light" href="{{ $back }}">{{ __('cancel') }}</a>
            </div>
        </div>

        <aside class="fm-side pe-first">
            <section class="sd-box pe-photo" id="pe-photo">
                <h2>{{ __('profile_photo') }}</h2>
                <label class="pf-photo" title="{{ __('pf_photo_change') }}">
                    @if ($person?->profile_photo)<img id="pe-picture" src="{{ asset('storage/' . $person->profile_photo) }}" alt="">@else<span id="pe-picture" aria-hidden="true">@if ($initials){{ $initials }}@else<b class="fas fa-user"></b>@endif</span>@endif
                    <i class="fas fa-camera" aria-hidden="true"></i>
                    <input type="file" class="visually-hidden" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/gif" aria-label="{{ __('pf_photo_change') }}" aria-describedby="pe-photo-note">
                </label>
                <p id="pe-photo-note" role="status">{{ __('pn_photo_first') }}</p>
                @error('profile_photo')<p class="fm-error">{{ $message }}</p>@enderror
            </section>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const text = {{ \Illuminate\Support\Js::from(['size' => __('file_size_limit_2mb'), 'type' => __('pe_photo_type'), 'ready' => __('pe_photo_ready'), 'different' => __('pn_different')]) }};
    const $ = (id) => document.getElementById(id), form = $('person-form'), file = $('profile_photo'), note = $('pe-photo-note');
    let changed = false;

    // Only the fields of the chosen role, and of the chosen way to sign in
    function only(parts, wanted) { parts.forEach((part) => { part.hidden = part.disabled = !wanted(part); }); }
    form.addEventListener('change', (event) => {
        if (event.target.name === 'role') only(form.querySelectorAll('[data-for]'), (part) => part.dataset.for.split(' ').includes(event.target.value));
        if (event.target.name === 'auth_method') only(form.querySelectorAll('[data-way]'), (part) => part.dataset.way === event.target.value);
    });

    // 0970 000 001 becomes +243970000001
    form.querySelectorAll('[type=tel]').forEach((input) => input.addEventListener('change', () => {
        const local = input.value.replace(/[^\d+]/g, '').match(/^(?:\+243|00243|243|0)?([1-9]\d{8})$/);
        if (local) input.value = '+243' + local[1];
    }));

    ['password', 'pin'].forEach((name) => {
        const code = $(name), again = $(name + '_confirmation');
        const check = () => { if (code.value) again.required = true; again.setCustomValidity(again.value !== code.value && again.value ? text.different : ''); };
        [code, again].forEach((input) => input.addEventListener('input', check));
        $('pe-show').addEventListener('change', (event) => { code.type = again.type = event.target.checked ? 'text' : 'password'; });
    });

    // Shown at once, saved with the form
    const original = $('pe-picture');
    let picture = original;
    function show(element) { picture.replaceWith(element); picture = element; }
    function say(message, bad) { note.textContent = message; note.className = bad ? 'fm-error' : ''; }
    file.addEventListener('change', () => {
        const photo = file.files[0];
        if (picture.src?.startsWith('blob:')) URL.revokeObjectURL(picture.src);
        const problem = photo && (!['image/jpeg', 'image/png', 'image/gif'].includes(photo.type) ? text.type : photo.size > 2 * 1024 * 1024 ? text.size : '');
        if (!photo || problem) { file.value = ''; show(original); say(problem || '', true); return; }
        show(Object.assign(new Image(), { src: URL.createObjectURL(photo), alt: '' }));
        say(text.ready);
    });

    form.addEventListener('input', (event) => { if (event.target.id !== 'pe-show') changed = true; });
    form.addEventListener('submit', () => { changed = false; form.querySelector('[type=submit]').disabled = true; });
    window.addEventListener('pageshow', () => { form.querySelector('[type=submit]').disabled = false; });
    window.addEventListener('beforeunload', (event) => { if (changed) { event.preventDefault(); event.returnValue = ''; } });

    // First error, or the field chosen on the page of the person
    if (location.hash === '#pin') form.querySelector('[name=auth_method][value=pin]').click();
    const target = form.querySelector('[aria-invalid]') || (location.hash && $(location.hash.slice(1)));
    if (target && form.contains(target)) { target.focus({ preventScroll: true }); target.scrollIntoView({ block: 'center' }); }
})();
</script>
@endpush
