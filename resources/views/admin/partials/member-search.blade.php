{{-- Finds a member by name, number, phone or card. $action: route; $search, $candidates, $member; needs js/card-scanner.js --}}
@push('styles')
<style>
    .ms-form { display: flex; align-items: flex-end; gap: 12px; }
    .ms-form > div { flex: 1; }
    .ms-form label { display: block; margin-bottom: 6px; font-weight: 500; }
    .ms-form input { width: 100%; height: 50px; padding: 0 16px; border: 1px solid #8b9a91; border-radius: 10px; font-size: 1.05rem; }
    .ms-form input:focus { outline: 3px solid #8ed60a; outline-offset: 1px; }
    .ms-form .sd-btn { min-height: 50px; }
    .ms-form > .ms-field { position: relative; }
    .ms-suggest { position: absolute; z-index: 30; top: calc(100% + 6px); left: 0; right: 0; max-height: 380px; margin: 0; padding: 6px; overflow-y: auto; border: 1px solid var(--line); border-radius: 12px; background: #fff; box-shadow: 0 14px 34px rgba(6, 61, 38, .2); }
    .ms-suggest[hidden] { display: none; }
    .ms-suggest [role=option] { display: flex; align-items: center; gap: 12px; min-height: 56px; padding: 8px 10px; border-radius: 8px; cursor: pointer; }
    .ms-suggest [aria-selected=true], .ms-suggest [role=option]:hover { background: #eef7dd; }
    .ms-suggest [role=option] > div { flex: 1; min-width: 0; overflow-wrap: anywhere; } .ms-suggest .la-sub { display: block; }
    .ms-suggest p { margin: 0; padding: 10px; color: var(--muted); }
    .ms-list { list-style: none; margin: 18px 0 0; padding: 0; }
    .ms-list li { display: flex; align-items: center; gap: 14px; padding: 12px 0; border-top: 1px solid var(--line); }
    .ms-list li > div { flex: 1; }
    .ms-note { margin: 18px 0 0; }
    .ms-note strong { display: block; }
    .ms-who { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; }
    .ms-who h2 { overflow-wrap: anywhere; }
    @media (max-width: 640px) { .ms-form { flex-wrap: wrap; } .ms-form > div { flex: 1 1 100%; } .ms-form .sd-btn { flex: 1 1 auto; padding-inline: 12px; } .ms-who .sd-btn { width: 100%; } }
</style>
@endpush

@php
    $letters = fn (string $name) => collect(preg_split('/[\s\-]+/u', trim($name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp

<section class="sd-box">
    @if ($member)
        <div class="ms-who">
            <div class="ul-who">
                @if ($member->profile_photo)<img class="ul-face" src="{{ asset('storage/' . $member->profile_photo) }}" alt="">@else<span class="ul-face" aria-hidden="true">{{ $letters($member->name) }}</span>@endif
                <div><h2>{{ $member->name }}</h2><span class="la-sub">{{ collect([$member->membership_number, $member->phone_number ?: __('ul_no_phone'), $member->zone?->name])->filter()->implode(' · ') }}</span></div>
            </div>
            <a class="sd-btn light" href="{{ route($action) }}">{{ __('ms_other') }}</a>
        </div>
        @if ($action !== 'admin.cards.create' && $member->card?->state() === 'expired')<p class="ms-note ul-none" role="status">{{ __('mk_expired_since', ['date' => $member->card->expires_at->format('d/m/Y')]) }}</p>@endif
    @else
        <form class="ms-form" id="member-search" method="GET" action="{{ route($action) }}" role="search">
            <div class="ms-field"><label for="search">{{ __('ms_label') }}</label><input type="search" id="search" name="search" value="{{ $search }}" maxlength="100" required autofocus autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="ms-suggest" placeholder="{{ __('ms_hint') }}">
                <div class="ms-suggest" id="ms-suggest" role="listbox" aria-label="{{ __('ms_suggest') }}" hidden></div>
                <span class="visually-hidden" id="ms-status" role="status"></span></div>
            <button type="submit" class="sd-btn"><i class="fas fa-search" aria-hidden="true"></i>{{ __('ms_find') }}</button>
            <button type="button" class="sd-btn light" data-bs-toggle="modal" data-bs-target="#scan-modal"><i class="fas fa-qrcode" aria-hidden="true"></i>{{ __('ms_scan') }}</button>
        </form>
        @if ($candidates->isNotEmpty())
            <p class="ms-note"><strong>{{ __('ms_several') }}</strong></p>
            <ul class="ms-list">
                @foreach ($candidates as $person)
                    <li>
                        <span class="ul-face" aria-hidden="true">{{ $letters($person->name) }}</span>
                        <div><strong>{{ $person->name }}</strong><span class="la-sub">{{ collect([$person->membership_number, $person->phone_number, $person->zone?->name])->filter()->implode(' · ') }}</span></div>
                        <a class="sd-btn light" href="{{ route($action, ['user_id' => $person->id]) }}" aria-label="{{ __('ms_choose') }} {{ $person->name }}">{{ __('ms_choose') }}</a>
                    </li>
                @endforeach
            </ul>
        @elseif ($search !== '')
            <p class="ms-note" role="alert"><strong class="la-warn">{{ __('ms_none', ['search' => $search]) }}</strong>{{ __('ms_none_text') }}</p>
        @endif
        <div class="modal fade ul-modal" id="scan-modal" tabindex="-1" aria-labelledby="scan-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><h2 id="scan-title">{{ __('lf_scan_title') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button></div>
                <div class="modal-body"><div id="qr-reader"></div></div>
            </div></div>
        </div>
    @endif
</section>

@if (! $member)
    @push('scripts')
    <script>
        // The code of the card is the member number: the search does the rest
        (function () {
            const modal = document.getElementById('scan-modal'), form = document.getElementById('member-search');
            let scanner = null;
            modal.addEventListener('shown.bs.modal', () => {
                scanner = CardScanner.mount('qr-reader', (code) => {
                    form.elements.search.value = code;
                    bootstrap.Modal.getInstance(modal).hide();
                    form.requestSubmit();
                }, {{ Js::from(['photo' => __('lf_scan_photo'), 'photoError' => __('lf_scan_photo_error'), 'cameraError' => __('lf_scan_error')]) }});
            });
            modal.addEventListener('hidden.bs.modal', () => { if (scanner) scanner.clear(); scanner = null; });
        })();

        // Members offered while the name is typed; without an answer, the "Find" button still works
        (function () {
            const form = document.getElementById('member-search'), input = form.elements.search, list = document.getElementById('ms-suggest'), status = document.getElementById('ms-status');
            const text = {{ Js::from(['none' => __('ms_suggest_none'), 'more' => __('ms_suggest_more'), 'found' => __('ms_suggest')]) }};
            let options = [], current = -1, timer = null, asked = null;

            const element = (tag, className, content) => { const made = document.createElement(tag); made.className = className; made.textContent = content; return made; };
            const initials = (name) => name.trim().split(/[\s-]+/).slice(0, 2).map((word) => word.charAt(0).toUpperCase()).join('');
            function close() { clearTimeout(timer); if (asked) asked.abort(); list.hidden = true; current = -1; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); }
            function mark(index) {
                current = index;
                options.forEach((option, i) => option.setAttribute('aria-selected', i === index));
                if (index < 0) { input.removeAttribute('aria-activedescendant'); return; }
                input.setAttribute('aria-activedescendant', options[index].id); options[index].scrollIntoView({ block: 'nearest' });
            }
            function show(answer) {
                options = answer.people.map((person, i) => {
                    const option = element('div', '', ''), words = document.createElement('div');
                    let face = element('span', 'ul-face', initials(person.name));
                    if (person.photo) { face = element('img', 'ul-face', ''); face.src = person.photo; face.alt = ''; } else face.setAttribute('aria-hidden', 'true');
                    words.append(element('strong', '', person.name), element('span', 'la-sub', person.details));
                    option.append(face, words); option.id = `ms-option-${i}`; option.dataset.url = person.url;
                    option.setAttribute('role', 'option'); option.setAttribute('aria-selected', 'false');
                    return option;
                });
                list.replaceChildren(...options);
                if (!options.length) list.append(element('p', '', text.none)); else if (answer.more) list.append(element('p', '', text.more));
                status.textContent = options.length ? `${text.found} : ${options.length}` : text.none;
                list.hidden = false; list.scrollTop = 0; input.setAttribute('aria-expanded', 'true'); mark(-1);
            }
            async function ask() {
                const typed = input.value.trim(), request = asked = new AbortController();
                try {
                    const answer = await fetch(`${form.action}?suggest=${encodeURIComponent(typed)}`, { signal: request.signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!answer.ok) throw new Error(answer.status);
                    const people = await answer.json();
                    if (asked === request && input.value.trim() === typed) show(people);
                } catch (error) { if (error.name !== 'AbortError') close(); }
            }
            input.addEventListener('input', () => {
                clearTimeout(timer); if (asked) asked.abort();
                if (input.value.trim().replace(/^[#\s]+/, '').length < 2) close(); else timer = setTimeout(ask, 200);
            });
            input.addEventListener('keydown', (event) => {
                if (list.hidden) return;
                if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && options.length) { event.preventDefault(); mark(event.key === 'ArrowDown' ? (current + 1) % options.length : (current <= 0 ? options.length : current) - 1); }
                else if (event.key === 'Enter' && current >= 0) { event.preventDefault(); location.href = options[current].dataset.url; }
                else if (event.key === 'Escape') { event.preventDefault(); close(); }
            });
            list.addEventListener('mousedown', (event) => event.preventDefault()); // the field keeps the focus
            list.addEventListener('click', (event) => { const option = event.target.closest('[role=option]'); if (option) location.href = option.dataset.url; });
            input.addEventListener('blur', close);
            form.addEventListener('submit', close);
        })();
    </script>
    @endpush
@endif
