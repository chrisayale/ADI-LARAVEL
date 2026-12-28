@extends('layouts.app')

@section('title', __('edit_profile') . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')
@include('partials.photo-styles')

@php
    $initials = collect(preg_split('/[\s\-]+/u', trim($user->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');

    // Field: [label, type, current value, max length, wide, autocomplete]
    $sections = [[__('personal_information'), null, [
        'name' => [__('full_name'), 'text', $user->name, 255, true, 'name'],
        'email' => [__('email_address'), 'email', $user->email, 255, false, 'email'],
        'phone_number' => [__('phone_number'), 'tel', $user->phone_number, 20, false, 'tel'],
        'national_id' => [__('national_id_passport'), 'text', $user->national_id, 255, true, 'off'],
        'address' => [__('physical_address'), 'textarea', $user->address, null, true, 'street-address'],
    ]]];
    if ($user->hasRole('member')) {
        $sections[] = [__('membership_information'), null, [
            'membership_number' => [__('membership_number'), 'text', $user->membership_number, null, false, 'off'],
            'membership_date' => [__('membership_date'), 'text', $user->membership_date?->format('d/m/Y'), null, false, 'off'],
        ]];
    } elseif ($user->hasRole('treasurer')) {
        $sections[] = [__('employment_information'), null, [
            'employee_id' => [__('employee_id'), 'text', $user->employee_id, null, true, 'off'],
            'position' => [__('position'), 'text', $user->position, 255, false, 'organization-title'],
            'employment_date' => [__('employment_date'), 'date', $user->employment_date?->format('Y-m-d'), null, false, 'off'],
        ]];
    }
    $sections[] = [__('next_of_kin_information'), __('tip_next_of_kin'), [
        'next_of_kin_name' => [__('next_of_kin_name'), 'text', $user->next_of_kin_name, 255, true, 'off'],
        'next_of_kin_phone' => [__('next_of_kin_phone'), 'tel', $user->next_of_kin_phone, 20, false, 'off'],
        'next_of_kin_relationship' => [__('relationship'), 'text', $user->next_of_kin_relationship, 100, false, 'off'],
    ]];
    $sections[] = [__('change_password'), __('pe_password_text'), [
        'current_password' => [__('current_password'), 'password', null, null, true, 'current-password'],
        'new_password' => [__('new_password'), 'password', null, null, false, 'new-password'],
        'new_password_confirmation' => [__('confirm_new_password'), 'password', null, null, false, 'new-password'],
    ]];
    $required = ['name', 'email'];
    $fixed = ['membership_number', 'membership_date', 'employee_id'];
    $help = ['membership_number' => __('membership_number_cannot_change'), 'membership_date' => __('pe_date_locked'), 'employee_id' => __('employee_id_cannot_change'), 'new_password' => __('pe_password_help')];
@endphp

@push('styles')
<style>
    .fm-input { scroll-margin-top: calc(var(--header-height, 90px) + 60px); }
    .fm-input[readonly] { background: #eef2ef; color: var(--muted); }
    .pe-photo { display: grid; justify-items: center; gap: 14px; text-align: center; scroll-margin-top: calc(var(--header-height, 90px) + 20px); }
    .pe-photo p { margin: 0; color: var(--muted); }
    .pe-photo .fm-error { color: #b42318; }
    .pe-photo .pf-photo { --deep: #fff; }
    .pe-photo .pf-photo > span { color: #fff; }
    .pe-photo .pf-photo i, .pe-photo .pf-photo:hover i { background: var(--green); color: #fff; }
    .pe-photo .pf-photo:focus-within { outline-color: var(--green); }
    .pe-advice { margin: 12px 0 0; padding-left: 20px; color: var(--muted); display: grid; gap: 8px; }
    .pe-advice li { display: list-item !important; }
    .pe-advice li::before { content: none !important; }
    .fm label.pe-show { display: inline-flex; align-items: center; gap: 10px; min-height: 44px; margin: 8px 0 0; cursor: pointer; }
    .pe-show input { width: 18px; height: 18px; accent-color: var(--green); }
    @media (max-width: 1150px) { .fm-side.pe-first { order: -1; } .pe-tips { display: none; } }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('edit_profile') }}</h1>
            <p>{{ __('pe_intro') }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('profile.show') }}">{{ __('back_to_profile') }}</a>
    </div>

    @if ($errors->any())<p class="fm-alert" role="alert">{{ __('sr_fix_errors') }}</p>@endif

    <form class="fm" id="profileForm" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div>
            @foreach ($sections as [$title, $intro, $fields])
                <section class="sd-box">
                    <h2 @style(['margin-bottom: 20px' => ! $intro])>{{ $title }}</h2>
                    @if ($intro)<p class="fm-intro">{{ $intro }}</p>@endif
                    <div class="fm-grid">
                        @foreach ($fields as $name => [$label, $type, $current, $max, $wide, $complete])
                            @php
                                $secret = $type === 'password';
                                $locked = in_array($name, $fixed, true);
                                $needed = in_array($name, $required, true);
                                $current = $secret || $locked ? $current : old($name, $current);
                                $described = trim((isset($help[$name]) ? "{$name}-help " : '') . ($errors->has($name) ? "{$name}-error" : ''));
                                $attributes = new \Illuminate\View\ComponentAttributeBag([
                                    'id' => $name, 'name' => $locked ? false : $name, 'class' => 'fm-input', 'required' => $needed, 'readonly' => $locked, 'maxlength' => $max ?? false,
                                    'autocomplete' => $complete, 'aria-describedby' => $described ?: false, 'aria-invalid' => $errors->has($name) ? 'true' : false,
                                ]);
                            @endphp
                            <div @class(['fm-wide' => $wide])>
                                <label for="{{ $name }}">{{ $label }}@if ($needed) <b aria-hidden="true">*</b>@endif</label>
                                @if ($type === 'textarea')<textarea {{ $attributes }} rows="2">{{ $current }}</textarea>
                                @else<input type="{{ $type }}" {{ $attributes }} value="{{ $current }}">@endif
                                @isset($help[$name])<p class="fm-help" id="{{ $name }}-help">{{ $help[$name] }}</p>@endisset
                                @error($name)<p class="fm-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    @isset($fields['new_password'])<label class="pe-show"><input type="checkbox" id="pe-show">{{ __('pe_show') }}</label>@endisset
                </section>
            @endforeach
            <div class="fm-send">
                <button class="sd-btn" type="submit">{{ __('update_profile') }}</button>
                <a class="sd-btn light" href="{{ route('profile.show') }}">{{ __('cancel') }}</a>
            </div>
        </div>

        <aside class="fm-side pe-first">
            <section class="sd-box pe-photo" id="pe-photo">
                <h2>{{ __('profile_photo') }}</h2>
                <label class="pf-photo" title="{{ __('pf_photo_change') }}">
                    @if ($user->profile_photo)<img id="pe-picture" src="{{ asset('storage/' . $user->profile_photo) }}" alt="">@else<span id="pe-picture" aria-hidden="true">{{ $initials }}</span>@endif
                    <i class="fas fa-camera" aria-hidden="true"></i>
                    <input type="file" class="visually-hidden" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/gif" aria-label="{{ __('pf_photo_change') }}" aria-describedby="pe-photo-note">
                </label>
                <p id="pe-photo-note" role="status">{{ __('max_size_2mb_formats') }}</p>
                @error('profile_photo')<p class="fm-error">{{ $message }}</p>@enderror
            </section>
            <section class="sd-box pe-tips">
                <h2>{{ __('pe_advice') }}</h2>
                <ul class="pe-advice">
                    @foreach (['tip_contact_info', 'tip_professional_photo', 'tip_change_password'] as $tip)<li>{{ __($tip) }}</li>@endforeach
                </ul>
            </section>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const text = {{ \Illuminate\Support\Js::from(['size' => __('file_size_limit_2mb'), 'type' => __('pe_photo_type'), 'ready' => __('pe_photo_ready'), 'again' => __('pe_password_again')]) }};
    const $ = (id) => document.getElementById(id), form = $('profileForm'), file = $('profile_photo'), note = $('pe-photo-note');
    const secrets = ['current_password', 'new_password', 'new_password_confirmation'].map($);
    let changed = false;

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

    $('pe-show').addEventListener('change', (event) => secrets.forEach((input) => { input.type = event.target.checked ? 'text' : 'password'; }));
    // The current password is only needed to choose a new one
    function check() {
        const [now, next, again] = secrets, wanted = secrets.some((input) => input.value !== '');
        secrets.forEach((input) => { input.required = wanted; });
        again.setCustomValidity(again.value && again.value !== next.value ? text.again : '');
    }
    secrets.forEach((input) => input.addEventListener('input', check));

    form.addEventListener('input', (event) => { if (event.target.id !== 'pe-show') changed = true; });
    form.addEventListener('submit', () => { changed = false; });
    window.addEventListener('beforeunload', (event) => { if (changed) { event.preventDefault(); event.returnValue = ''; } });

    // First error, or the field chosen on the profile page
    const target = form.querySelector('[aria-invalid]') || (location.hash && $(location.hash.slice(1)));
    if (target && form.contains(target)) { target.focus({ preventScroll: true }); (target === file ? $('pe-photo') : target).scrollIntoView({ block: 'center' }); }
})();
</script>
@endpush
