@extends('layouts.guest')

@section('title', __('request_sacco_title') . ' - ADI-digital')

@php
    $provinces = config('provinces');

    // One entry per step. Field: [label, type, required, icon, placeholder, max length, autocomplete, wide]
    $steps = [
        ['title' => __('sr_step_sacco'), 'intro' => __('sr_step_sacco_intro'), 'fields' => [
            'name' => [__('sacco_name'), 'text', true, 'fa-building-columns', __('sr_name_example'), 255, 'organization', true],
            'phone_number' => [__('official_mobile_money_number'), 'tel', true, 'fa-mobile-screen', '+243 990 000 000', 20, 'off', false],
            'email' => [__('official_email_optional'), 'email', false, 'fa-envelope', 'contact@exemple.cd', 255, 'off', false],
            'description' => [__('sr_description'), 'textarea', false, null, __('description_placeholder'), 5000, 'off', true],
        ]],
        ['title' => __('sr_step_location'), 'intro' => __('sr_step_location_intro'), 'fields' => [
            'province' => [__('province'), 'select', true, 'fa-map', __('sr_choose'), null, 'off', true],
            'territory' => [__('territory_commune'), 'text', true, 'fa-location-dot', __('sr_territory_example'), 100, 'off', false],
            'city_village' => [__('city_village_quarter'), 'text', true, 'fa-house', __('sr_city_example'), 100, 'off', false],
            'address' => [__('detailed_address_optional'), 'textarea', false, null, __('address_placeholder'), 255, 'off', true],
        ]],
        ['title' => __('sr_step_applicant'), 'intro' => __('sr_step_applicant_intro'), 'fields' => [
            'applicant_name' => [__('sr_your_name'), 'text', true, 'fa-user', __('sr_your_name_example'), 255, 'name', false],
            'applicant_role' => [__('applicant_role'), 'text', true, 'fa-id-badge', __('sr_role_example'), 100, 'organization-title', false],
            'applicant_phone' => [__('sr_your_phone'), 'tel', true, 'fa-phone', '+243 990 000 000', 20, 'tel', false],
            'applicant_email' => [__('sr_your_email'), 'email', false, 'fa-envelope', 'nom@exemple.cd', 255, 'email', false],
        ]],
    ];
    $help = ['phone_number' => __('mobile_money_description') . '.', 'applicant_phone' => __('sr_phone_help')];
@endphp

@push('styles')
<style>
    .sr { --green: #0b5a2f; --deep: #063d20; --lime: #8ed60a; --sun: #ffd21a; --line: #d3ddd7; --muted: #55635b; --bad: #b42318;
        display: grid; grid-template-columns: minmax(320px, 5fr) 8fr; min-height: 100vh; line-height: 1.5; color: #17231c; }
    .sr * { min-width: 0; }
    .sr-side { position: relative; overflow: hidden; background: var(--deep); color: #fff; }
    .sr-side-in { position: sticky; top: 0; z-index: 1; min-height: 100vh; padding: clamp(24px, 4vw, 56px); display: flex; flex-direction: column; }
    .sr-side svg { position: absolute; inset: auto 0 0; width: 100%; height: 240px; }
    .sr-brand { display: inline-flex; align-items: center; gap: 12px; color: #fff; font: 700 1.1rem Montserrat, sans-serif; text-decoration: none; }
    .sr-brand img { width: 48px; height: 48px; border-radius: 12px; background: #fff; }
    .sr-side h1 { margin: clamp(28px, 7vh, 72px) 0 14px; font-size: clamp(1.8rem, 3vw, 2.7rem); line-height: 1.12; text-wrap: balance; }
    .sr-side p { color: #d5e6db; max-width: 40ch; }
    .sr-next { list-style: none; margin: 28px 0 0; padding: 0; display: grid; gap: 20px; }
    .sr-next li { display: grid; grid-template-columns: 40px 1fr; gap: 14px; }
    .sr-next i { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; background: var(--sun); color: var(--deep); }
    .sr-next strong { display: block; }
    .sr-next span { color: #d5e6db; font-size: .92rem; }

    .sr-main { background: #fff; padding: clamp(24px, 4vw, 56px) clamp(16px, 5vw, 80px); }
    .sr-in { max-width: 720px; margin: 0 auto; }
    .sr-top { text-align: right; font-size: .94rem; color: var(--muted); margin-bottom: clamp(20px, 4vh, 44px); }
    .sr a.sr-link, .sr-edit { color: var(--green); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }

    .sr-steps { list-style: none; padding: 0; margin: 0 0 36px; display: none; grid-template-columns: repeat(5, 1fr); gap: 10px; }
    .js .sr-steps { display: grid; }
    .sr-steps button { width: 100%; min-height: 44px; padding: 10px 0 0; border: 0; border-top: 4px solid var(--line); background: none; text-align: left; font-size: .92rem; color: var(--muted); }
    .sr-steps .done button { border-color: var(--green); color: var(--green); }
    .sr-steps .now button { border-color: var(--lime); color: #17231c; font-weight: 600; }
    .sr-steps button:disabled { cursor: default; }

    .sr fieldset { margin: 0 0 40px; }
    .js fieldset[hidden] { display: none; }
    .sr h2 { font-size: 1.5rem; margin: 0 0 4px; outline: 0; }
    .sr-intro { color: var(--muted); margin: 0 0 26px; }
    .sr-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 22px 20px; align-items: start; }
    .sr-services { display: grid; gap: 12px; }
    .sr label.sr-service, label.sr-service { display: flex; gap: 14px; padding: 16px; border: 1px solid #a9b8af; border-radius: 12px; cursor: pointer; }
    .sr-service:has(:checked) { border-color: var(--green); background: #eff6e4; }
    .sr-service input { flex: none; width: 22px; height: 22px; margin-top: 2px; accent-color: var(--green); }
    .sr-service strong { display: block; } .sr-service span span { color: var(--muted); }
    .sr-wide { grid-column: 1 / -1; }
    .sr label { display: block; font-weight: 500; margin-bottom: 6px; }
    .sr label b { color: var(--bad); font-weight: 600; }
    .sr-box { position: relative; }
    .sr-box i { position: absolute; left: 16px; top: 18px; color: #6d7d74; pointer-events: none; }
    .sr-input { width: 100%; min-height: 52px; padding: 12px 14px; border: 1px solid #a9b8af; border-radius: 10px; background: #fff; font-size: 1rem; color: inherit; transition: border-color .15s, box-shadow .15s; }
    .sr-box i + .sr-input { padding-left: 46px; }
    select.sr-input { appearance: none; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%2355635b' stroke-width='2' d='m3 6 5 5 5-5'/%3E%3C/svg%3E") no-repeat right 16px center / 14px; padding-right: 44px; }
    textarea.sr-input { min-height: 104px; resize: vertical; }
    .sr-input::placeholder { color: #75847b; }
    .sr-input:focus { outline: 0; border-color: var(--green); box-shadow: 0 0 0 4px rgba(142, 214, 10, .3); }
    .sr-input.bad { border-color: var(--bad); }
    .sr-help, .sr-err { font-size: .88rem; margin: 6px 0 0; color: var(--muted); }
    .sr-err { color: var(--bad); font-weight: 500; }
    .sr-err:empty { display: none; }
    .sr-alert { padding: 14px 16px; margin-bottom: 24px; border-radius: 10px; background: #fdecea; color: #7a1a12; }
    .sr-same { display: none; margin-top: 8px; padding: 6px 0; min-height: 36px; border: 0; background: none; font-size: .9rem; }

    .sr-sum { margin: 0; }
    .sr-sum section { padding: 18px 0; border-top: 1px solid var(--line); }
    .sr-sum header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
    .sr-sum h3 { font-size: 1.05rem; margin: 0; }
    .sr-edit { border: 0; background: none; min-height: 44px; padding: 0 4px; }
    .sr-sum dl { margin: 0; display: grid; grid-template-columns: minmax(120px, 2fr) 3fr; gap: 6px 16px; }
    .sr-sum dt { font-weight: 400; color: var(--muted); }
    .sr-sum dd { margin: 0; font-weight: 500; overflow-wrap: anywhere; white-space: pre-line; }

    .sr-nav { display: flex; justify-content: space-between; gap: 12px; }
    .sr-btn { min-height: 52px; padding: 12px 28px; border-radius: 10px; border: 1px solid var(--green); background: var(--green); color: #fff; font-weight: 600; font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 10px; }
    .sr-btn:hover { background: var(--deep); color: #fff; }
    .sr-btn.alt { background: #fff; color: var(--green); }
    .sr-btn.alt:hover { background: #eff6e4; }
    .sr-btn:disabled { opacity: .7; }
    .sr button:focus-visible, .sr a:focus-visible { outline: 3px solid var(--lime); outline-offset: 3px; }
    .sr [hidden], .sr-back, .sr-forward { display: none; }
    .js .sr-back:not([hidden]), .js .sr-forward:not([hidden]) { display: inline-flex; }
    .js .sr-same:not([hidden]) { display: inline-block; }
    .sr-forward, .sr-send { margin-left: auto; }

    .sr-done { padding-top: 4vh; }
    .sr-done > i { width: 76px; height: 76px; border-radius: 50%; display: grid; place-items: center; background: var(--lime); color: var(--deep); font-size: 2rem; margin-bottom: 24px; }
    .sr-ref { margin: 26px 0; padding: 18px 22px; border-radius: 12px; background: #eff6e4; }
    .sr-ref strong { display: block; font: 700 1.9rem Montserrat, sans-serif; letter-spacing: .06em; user-select: all; overflow-wrap: anywhere; }

    @media (max-width: 900px) {
        .sr { grid-template-columns: 1fr; }
        .sr-side-in { position: relative; min-height: 0; padding: 20px clamp(16px, 5vw, 80px) 30px; }
        .sr-side h1 { margin: 22px 0 8px; }
        .sr-side p { margin: 0; max-width: none; }
        .sr-next, .sr-side svg { display: none; }
        .sr-top { text-align: left; }
    }
    @media (max-width: 600px) {
        .sr-grid { grid-template-columns: 1fr; }
        .sr-steps li:not(.now) button { font-size: 0; }
        .sr-steps { grid-template-columns: repeat(5, auto); margin-bottom: 26px; }
        .sr-steps .now { min-width: 34vw; }
        .sr-btn { padding-inline: 18px; }
        .sr-forward, .sr-send { flex: 1; }
        .sr-sum dl { grid-template-columns: 1fr; gap: 0; }
        .sr-sum dd { margin-bottom: 10px; }
    }
    @media (prefers-reduced-motion: reduce) { .sr * { transition: none !important; } }
</style>
@endpush

@section('content')
<div class="sr">
    <aside class="sr-side">
        <svg viewBox="0 0 600 240" preserveAspectRatio="none" aria-hidden="true">
            <path fill="#0b5a2f" d="M0 70C130 190 330 190 600 30v210H0z"/>
            <path fill="#4fae12" d="M0 130c150 90 330 80 600-50v160H0z"/>
            <path fill="#8ed60a" d="M0 165c170 70 350 55 600-62v14C360 230 170 240 0 183z"/>
            <path fill="#074a26" d="M0 190c190 60 370 40 600-60v110H0z"/>
        </svg>
        <div class="sr-side-in">
            <div><a class="sr-brand" href="{{ url('/') }}"><img src="{{ asset('logo-small.png?v=2') }}" alt="">ADI-digital</a></div>
            <h1>{{ __('sr_headline') }}</h1>
            <p>{{ __('sr_lead') }}</p>
            <ul class="sr-next">
                @foreach (['send' => 'fa-paper-plane', 'review' => 'fa-user-check', 'open' => 'fa-key'] as $key => $icon)
                    <li><i class="fas {{ $icon }}" aria-hidden="true"></i><div><strong>{{ __("sr_{$key}_title") }}</strong><span>{{ __("sr_{$key}_text") }}</span></div></li>
                @endforeach
            </ul>
        </div>
    </aside>

    <main class="sr-main">
        <div class="sr-in">
            <div class="sr-top">{{ __('sr_have_account') }} <a class="sr-link" href="{{ route('login') }}">{{ __('login') }}</a></div>

            @if (session('success'))
                <div class="sr-done" role="status">
                    <i class="fas fa-check" aria-hidden="true"></i>
                    <h2>{{ __('sr_done_title') }}</h2>
                    <p>{{ session('success') }}</p>
                    @if (session('request_code'))
                        <div class="sr-ref">{{ __('sr_reference') }}<strong>{{ session('request_code') }}</strong></div>
                    @endif
                    <a class="sr-btn" href="{{ url('/') }}">{{ __('sr_back_home') }}</a>
                </div>
            @else
                <form method="POST" action="{{ route('request-sacco.store') }}" id="sr-form">
                    @csrf
                    <ol class="sr-steps">
                        @foreach ([__('fs_step'), ...array_column($steps, 'title'), __('sr_step_review')] as $title)
                            <li><button type="button" aria-label="{{ $title }}">{{ $title }}</button></li>
                        @endforeach
                    </ol>

                    @if ($errors->any())
                        <div class="sr-alert" role="alert">{{ __('sr_fix_errors') }}</div>
                    @endif

                    <fieldset data-step id="sr-services">
                        <h2 tabindex="-1">{{ __('fs_title') }}</h2>
                        <p class="sr-intro">{{ __('fs_intro') }}</p>
                        <div class="sr-services">
                            @foreach (\App\Models\Sacco::REQUESTED_SERVICES as $service)
                                <label class="sr-service"><input type="checkbox" name="services[]" value="{{ $service }}" @checked(in_array($service, (array) old('services', []), true))><span><strong>{{ __("fs_{$service}") }}</strong><span>{{ __("fs_{$service}_text") }}</span></span></label>
                            @endforeach
                        </div>
                        <p @class(['sr-err', 'bad' => $errors->has('services') || $errors->has('services.*')]) id="services-error" role="alert">{{ $errors->first('services') ?: $errors->first('services.*') }}</p>
                    </fieldset>

                    @foreach ($steps as $step)
                        <fieldset data-step>
                            <h2 tabindex="-1">{{ $step['title'] }}</h2>
                            <p class="sr-intro">{{ $step['intro'] }}</p>
                            <div class="sr-grid">
                                @foreach ($step['fields'] as $name => [$label, $type, $required, $icon, $placeholder, $max, $autocomplete, $wide])
                                    @php
                                        $attributes = new \Illuminate\View\ComponentAttributeBag([
                                            'id' => $name, 'name' => $name, 'required' => $required, 'autocomplete' => $autocomplete,
                                            'maxlength' => $max ?? false, 'class' => 'sr-input' . ($errors->has($name) ? ' bad' : ''),
                                            'aria-describedby' => (isset($help[$name]) ? "{$name}-help " : '') . "{$name}-error",
                                            'aria-invalid' => $errors->has($name) ? 'true' : false,
                                        ]);
                                    @endphp
                                    <div @class(['sr-wide' => $wide])>
                                        <label for="{{ $name }}">{{ $label }}@if ($required) <b aria-hidden="true">*</b>@endif</label>
                                        <div class="sr-box">
                                            @if ($icon)<i class="fas fa-fw {{ $icon }}" aria-hidden="true"></i>@endif
                                            @if ($type === 'textarea')
                                                <textarea {{ $attributes }} rows="3" placeholder="{{ $placeholder }}">{{ old($name) }}</textarea>
                                            @elseif ($type === 'select')
                                                <select {{ $attributes }}>
                                                    <option value="">{{ $placeholder }}</option>
                                                    @foreach ($provinces as $province)
                                                        <option value="{{ $province }}" @selected(old($name) === $province)>{{ $province }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input {{ $attributes }} type="{{ $type }}" value="{{ old($name) }}" placeholder="{{ $placeholder }}">
                                            @endif
                                        </div>
                                        @isset($help[$name])<p class="sr-help" id="{{ $name }}-help">{{ $help[$name] }}</p>@endisset
                                        <p class="sr-err" id="{{ $name }}-error">{{ $errors->first($name) }}</p>
                                        @if ($name === 'applicant_phone')
                                            <button type="button" class="sr-same sr-link sr-edit" id="sr-same">{{ __('sr_same_phone') }}</button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach

                    <fieldset data-step id="sr-review" hidden>
                        <h2 tabindex="-1">{{ __('sr_step_review') }}</h2>
                        <p class="sr-intro">{{ __('sr_step_review_intro') }}</p>
                        <div class="sr-sum" id="sr-sum"></div>
                    </fieldset>

                    <div class="sr-nav">
                        <button type="button" class="sr-btn alt sr-back" hidden>{{ __('sr_back') }}</button>
                        <button type="button" class="sr-btn sr-forward">{{ __('sr_continue') }}</button>
                        <button type="submit" class="sr-btn sr-send">{{ __('sr_submit') }}</button>
                    </div>
                </form>
            @endif
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script>
{
    // Without this script the form still works: every section is shown on one page.
    const form = document.getElementById('sr-form');
    if (form) {
        const text = {{ Illuminate\Support\Js::from(['required' => __('sr_required'), 'email' => __('sr_bad_email'), 'phone' => __('sr_bad_phone'), 'edit' => __('sr_edit'), 'sending' => __('sr_sending'), 'services' => __('fs_choose_one')]) }};
        const steps = [...form.querySelectorAll('[data-step]')], tabs = [...form.querySelectorAll('.sr-steps li')];
        const back = form.querySelector('.sr-back'), forward = form.querySelector('.sr-forward'), send = form.querySelector('.sr-send');
        const same = document.getElementById('sr-same'), last = steps.length - 1;
        const fields = (step) => [...step.querySelectorAll('.sr-input')];
        const digits = (value) => value.replace(/\D/g, '');
        let current = 0, reached = 0;

        const problem = (field) => {
            const value = field.value.trim();
            if (!value) return field.required ? text.required : '';
            if (field.type === 'email' && !field.checkValidity()) return text.email;
            if (field.type === 'tel' && (/[^\d\s+().-]/.test(value) || digits(value).length < 9)) return text.phone;
            return '';
        };
        const check = (field) => {
            const message = problem(field);
            document.getElementById(field.id + '-error').textContent = message;
            field.classList.toggle('bad', !!message);
            message ? field.setAttribute('aria-invalid', 'true') : field.removeAttribute('aria-invalid');
            return !message;
        };
        const boxes = [...form.querySelectorAll('[name="services[]"]')];
        const servicesOk = () => boxes.some((box) => box.checked);
        const checkServices = () => {
            document.getElementById('services-error').textContent = servicesOk() ? '' : text.services;
            return servicesOk();
        };
        boxes.forEach((box) => box.addEventListener('change', checkServices));
        const checkStep = (step) => {
            if (step.id === 'sr-services' && !checkServices()) { boxes[0].focus(); return false; }
            const wrong = fields(step).filter((field) => !check(field));
            if (wrong.length) wrong[0].focus();
            return !wrong.length;
        };

        const summary = () => {
            document.getElementById('sr-sum').replaceChildren(...steps.slice(0, last).map((step, index) => {
                const section = document.createElement('section'), header = document.createElement('header');
                const title = document.createElement('h3'), edit = document.createElement('button'), list = document.createElement('dl');
                title.textContent = tabs[index].textContent.trim();
                edit.type = 'button'; edit.className = 'sr-edit'; edit.textContent = text.edit;
                edit.setAttribute('aria-label', `${text.edit} : ${title.textContent}`);
                edit.onclick = () => show(index);
                header.append(title, edit);
                if (step.id === 'sr-services') for (const box of boxes) {
                    if (!box.checked) continue;
                    const value = document.createElement('dd');
                    value.style.gridColumn = '1 / -1';
                    value.textContent = box.parentElement.querySelector('strong').textContent;
                    list.append(value);
                }
                for (const field of fields(step)) {
                    if (!field.value.trim()) continue;
                    const label = document.createElement('dt'), value = document.createElement('dd');
                    label.textContent = form.querySelector(`label[for="${field.id}"]`).firstChild.textContent.replace(/\s*\([^)]*\)\s*$/, '').trim();
                    value.textContent = field.value.trim();
                    list.append(label, value);
                }
                section.append(header, list);
                return section;
            }));
        };

        const show = (index, focus = true) => {
            current = index; reached = Math.max(reached, index);
            if (index === last) summary();
            steps.forEach((step, i) => step.hidden = i !== index);
            tabs.forEach((tab, i) => {
                tab.className = i === index ? 'now' : i < reached ? 'done' : '';
                const button = tab.firstElementChild;
                button.disabled = i > reached;
                i === index ? button.setAttribute('aria-current', 'step') : button.removeAttribute('aria-current');
            });
            back.hidden = index === 0; forward.hidden = index === last; send.hidden = index !== last;
            same.hidden = !form.phone_number.value.trim() || form.applicant_phone.value === form.phone_number.value;
            if (focus) { steps[index].querySelector('h2').focus({ preventScroll: true }); form.scrollIntoView({ block: 'start' }); }
        };
        const go = (index) => {
            // Going forward never skips a section that is not complete
            for (let i = current; i < index; i++) if (!checkStep(steps[i])) { if (i !== current) { show(i); checkStep(steps[i]); } return; }
            show(index);
        };

        form.classList.add('js');
        form.noValidate = true;
        forward.onclick = () => go(current + 1);
        back.onclick = () => show(current - 1);
        tabs.forEach((tab, i) => tab.firstElementChild.onclick = () => go(i));
        same.onclick = () => { form.applicant_phone.value = form.phone_number.value; check(form.applicant_phone); same.hidden = true; form.applicant_phone.focus(); };

        form.addEventListener('focusout', ({ target }) => {
            if (!target.matches('.sr-input') || !target.value.trim()) return;
            // 0990 000 000 is written the international way: +243990000000
            if (target.type === 'tel' && /^0\d{9}$/.test(digits(target.value))) target.value = '+243' + digits(target.value).slice(1);
            check(target);
        });
        form.addEventListener('input', ({ target }) => { if (target.matches('.bad')) check(target); });
        form.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target.matches('input') && current !== last) { event.preventDefault(); go(current + 1); }
        });
        form.addEventListener('submit', (event) => {
            const wrong = steps.slice(0, last).findIndex((step) => (step.id === 'sr-services' && !servicesOk()) || fields(step).some((field) => problem(field)));
            if (wrong >= 0) { event.preventDefault(); show(wrong); checkStep(steps[wrong]); return; }
            send.disabled = true; send.textContent = text.sending;
        });
        // Coming back with the browser's Back button: the form can be sent again
        const label = send.textContent;
        addEventListener('pageshow', () => { send.disabled = false; send.textContent = label; });

        const refused = steps.findIndex((step) => step.querySelector('.bad'));
        if (refused >= 0) reached = last;
        show(Math.max(refused, 0), refused >= 0);
    }
}
</script>
@endpush
