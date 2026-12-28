@extends('layouts.app')

@section('title', __('msg_compose_new_notification') . ' - ADI-digital')

@include('notifications.styles')
@include('partials.form-styles')

@php
    $to = in_array(old('recipient_type'), ['role', 'specific'], true) ? old('recipient_type') : 'all';
    $chosen = array_map('strval', array_filter((array) old('recipients'), 'is_scalar'));
@endphp

@push('styles')
<style>
    .nt-people { max-height: 340px; margin: 10px 0 0; padding: 0; overflow-y: auto; list-style: none; border: 1px solid #8b9a91; border-radius: 10px; }
    .nt-people li + li { border-top: 1px solid var(--line); }
    .fm .nt-people label { display: flex; align-items: center; gap: 12px; margin: 0; padding: 10px 14px; cursor: pointer; }
    .nt-people input { flex: none; width: 22px; height: 22px; accent-color: var(--green); }
    .nt-people li:has(:checked) { background: #eff6e4; }
    .fm .sd-btn:disabled { opacity: .5; cursor: not-allowed; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('msg_compose_new_notification') }}</h1><p>{{ __('nt_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('notifications.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('msg_notifications') }}</a>
    </div>

    @if ($errors->any())
        <div class="la-error" role="alert"><strong>{{ __('sn_errors') }}</strong><ul class="mb-0 mt-1">@foreach (array_unique($errors->all()) as $error) <li>{{ $error }}</li> @endforeach</ul></div>
    @endif

    <form class="fm" id="note-form" method="POST" action="{{ route('notifications.send') }}">
        @csrf
        <div class="sd-box">
            <div class="fm-grid">
                <fieldset class="fm-wide"><legend>{{ __('nt_to') }}</legend>
                    <div class="fm-choice">
                        @foreach (['all', 'role', 'specific'] as $value)<label class="fm-option"><input type="radio" name="recipient_type" value="{{ $value }}" @checked($to === $value)>{{ __("nt_to_{$value}") }}</label>@endforeach
                    </div>
                </fieldset>
                <div class="fm-wide" id="role-row"><label for="role">{{ __('nt_role') }}</label><select class="fm-input" id="role" name="role">@foreach ($roles as $role => $count)<option value="{{ $role }}" data-count="{{ $count }}" @selected(old('role') === $role)>{{ __("nt_role_{$role}") }} ({{ $count }})</option>@endforeach</select></div>
                <div class="fm-wide" id="people-row">
                    <label for="find">{{ __('nt_pick') }}</label>
                    <input class="fm-input" type="search" id="find" autocomplete="off" placeholder="{{ __('nt_find') }}">
                    <ul class="nt-people" tabindex="0" aria-label="{{ __('nt_pick') }}">
                        @foreach ($members as $person)<li><label><input type="checkbox" name="recipients[]" value="{{ $person->id }}" @checked(in_array((string) $person->id, $chosen, true))><span>{{ $person->name }}<span class="la-sub">{{ $person->membership_number }}</span></span></label></li>@endforeach
                    </ul>
                </div>
                <div class="fm-wide"><label for="type">{{ __('nt_subject') }}</label><select class="fm-input" id="type" name="type" required>@foreach ($types as $name)<option value="{{ $name }}" @selected(old('type') === $name)>{{ __("notification_type_{$name}") }}</option>@endforeach</select></div>
                <div class="fm-wide"><label for="title">{{ __('nt_title') }}</label><input class="fm-input" id="title" name="title" maxlength="255" required value="{{ old('title') }}" placeholder="{{ __('nt_title_hint') }}"></div>
                <div class="fm-wide"><label for="message">{{ __('nt_message') }}</label><textarea class="fm-input" id="message" name="message" maxlength="2000" rows="6" required>{{ old('message') }}</textarea></div>
            </div>
            <div class="fm-send mt-4 mb-0"><button type="submit" class="sd-btn" id="send"><i class="fas fa-paper-plane" aria-hidden="true"></i>{{ __('nt_send') }}</button></div>
        </div>
        <aside class="sd-box fm-side">
            <h2>{{ __('nt_preview') }}</h2>
            <p class="la-sub" id="people" aria-live="polite"></p>
            <p class="mt-3 mb-0" style="overflow-wrap: anywhere"><strong id="see-title"></strong></p>
            <p class="nt-text mt-1" id="see-message"></p>
            <p class="la-sub mt-3 mb-0">{{ __('nt_whatsapp') }}</p>
        </aside>
    </form>

    <section class="sd-box">
        <h2>{{ __('nt_sent') }}</h2>
        @if ($sent->isEmpty())<p class="sd-done">{{ __('nt_sent_none') }}</p>
        @else
            <table class="la-table mt-2">
                <thead><tr><th>{{ __('nt_title') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('nt_subject') }}</th><th class="num">{{ __('nt_received') }}</th><th class="num">{{ __('nt_opened') }}</th></tr></thead>
                <tbody>
                    @foreach ($sent as $line)
                        <tr>
                            <td data-label="{{ __('nt_title') }}"><div><strong>{{ $line->title }}</strong><span class="la-sub">{{ \Illuminate\Support\Str::limit($line->message, 80) }}</span></div></td>
                            <td data-label="{{ __('ph_when') }}"><span class="la-nw">{{ \Carbon\Carbon::parse($line->sent_at)->format('d/m/Y H:i') }}</span></td>
                            <td data-label="{{ __('nt_subject') }}">{{ __("notification_type_{$line->type}") }}</td>
                            <td data-label="{{ __('nt_received') }}" class="num">{{ $line->people }}</td>
                            <td data-label="{{ __('nt_opened') }}" class="num">{{ $line->opened }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const $id = (id) => document.getElementById(id), form = $id('note-form'), fields = form.elements, boxes = [...form.querySelectorAll('.nt-people input')];
        const everyone = {{ Js::from($everyone) }}, text = {{ Js::from(['one' => __('nt_one'), 'many' => __('nt_many'), 'nobody' => __('nt_nobody'), 'title' => __('nt_title'), 'message' => __('nt_message'), 'sure' => __('nt_sure')]) }};
        const plain = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const count = () => ({ all: everyone, role: Number($id('role').selectedOptions[0].dataset.count), specific: boxes.filter(box => box.checked).length })[fields.recipient_type.value];
        function refresh() {
            const to = fields.recipient_type.value, people = count();
            $id('role-row').hidden = to !== 'role'; $id('people-row').hidden = to !== 'specific';
            $id('role').disabled = to !== 'role'; boxes.forEach(box => { box.disabled = to !== 'specific'; });
            $id('people').textContent = people ? (people === 1 ? text.one : text.many.replace(':count', people)) : text.nobody;
            $id('see-title').textContent = $id('title').value || text.title;
            $id('see-message').textContent = $id('message').value || text.message;
            $id('send').disabled = !people;
        }
        $id('find').addEventListener('input', () => { const words = plain($id('find').value.trim()); boxes.forEach(box => { const row = box.closest('li'); row.hidden = !plain(row.textContent).includes(words); }); });
        $id('find').addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
        form.addEventListener('input', refresh);
        form.addEventListener('submit', (event) => {
            if (!confirm(text.sure.replace(':count', count()))) { event.preventDefault(); return; }
            $id('send').disabled = true; // never send it twice
        });
        window.addEventListener('pageshow', refresh);
        refresh();
    })();
</script>
@endpush
