{{-- The loan request form. $own: the member fills it in for themselves; $members: the people the office can choose --}}
@php $own ??= false; @endphp
@include('admin.loans.partials.styles')

@push('styles')
<style>
    .lf { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 24px; align-items: start; }
    .lf [hidden] { display: none !important; }
    .lf-step { display: grid; grid-template-columns: 40px 1fr; gap: 14px; align-items: center; margin-bottom: 20px; }
    .lf-step > b { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; background: #e6f3d0; color: var(--green); font-family: Montserrat, sans-serif; }
    .lf-step p { margin: 2px 0 0; color: var(--muted); font-size: .95rem; }
    .lf-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 18px 20px; }
    .lf-grid.three { grid-template-columns: repeat(3, 1fr); }
    .lf-wide { grid-column: 1 / -1; }
    .lf label { display: block; font-weight: 500; }
    .lf label > small { font-weight: 400; color: var(--muted); font-size: .92rem; }
    .lf input:not([type=checkbox]):not([type=hidden]), .lf select, .lf textarea { display: block; width: 100%; min-height: 48px; margin-top: 6px; padding: 10px 14px; border: 1px solid #a9b8af; border-radius: 10px; background-color: #fff; color: #17231c; font-weight: 400; }
    .lf input:focus, .lf select:focus, .lf textarea:focus { outline: 3px solid #8ed60a; outline-offset: 1px; }
    .lf input[readonly] { background-color: #f1f5f2; }
    .lf input[type=file] { padding: 9px 12px; }
    .lf [aria-invalid=true] { border-color: #b42318 !important; }
    .lf-hint { display: block; margin-top: 6px; color: var(--muted); font-size: .92rem; font-weight: 400; }
    .lf-bad { display: block; margin-top: 6px; color: #b42318; font-size: .95rem; font-weight: 400; }
    .lf-check { display: flex !important; align-items: center; gap: 12px; min-height: 46px; cursor: pointer; }
    .lf-check input { width: 22px; height: 22px; flex: none; accent-color: var(--green); }
    .lf fieldset { min-width: 0; margin: 0; padding: 0; border: 0; }
    .lf fieldset[disabled] { display: none; }
    .lf-pick { position: relative; display: flex; gap: 10px; align-items: flex-end; }
    .lf-pick > div { flex: 1; position: relative; }
    .lf-pick .sd-btn { min-height: 48px; }
    .lf-list { position: absolute; z-index: 20; inset: calc(100% + 4px) 0 auto; max-height: 290px; overflow-y: auto; margin: 0; padding: 6px; list-style: none; background: #fff; border: 1px solid #a9b8af; border-radius: 10px; box-shadow: 0 12px 28px rgba(6, 61, 32, .16); }
    .lf-list li { padding: 9px 12px; border-radius: 7px; cursor: pointer; }
    .lf-list li[aria-selected=true], .lf-list li[role=option]:hover { background: #eff6e4; }
    .lf-list span, .lf-who span { display: block; color: var(--muted); font-size: .92rem; }
    .lf-who { display: flex; align-items: center; gap: 14px; margin-top: 12px; padding: 12px 14px; border-radius: 10px; background: #f3f8ec; }
    .lf-who > i { color: #3f9a0c; font-size: 1.3rem; }
    .lf-who .late { color: #8a5a00; }
    .lf-row { padding: 18px 0; border-top: 1px solid var(--line); }
    .lf-row:first-child { padding-top: 0; border-top: 0; }
    .lf-row-top { display: flex; align-items: center; justify-content: space-between; min-height: 40px; margin-bottom: 8px; }
    .lf-row-top button { border: 0; background: none; color: #b42318; font-weight: 600; min-height: 44px; padding: 0 6px; }
    .lf-row-top button:hover { text-decoration: underline; }
    .lf-sum { position: sticky; top: 104px; padding: 24px; border-radius: 16px; background: var(--deep); color: #fff; }
    .lf-sum h2 { font-size: 1.1rem; }
    .lf-sum .big { margin: 14px 0 0; font: 700 2rem/1.15 Montserrat, sans-serif; overflow-wrap: anywhere; }
    .lf-sum p { margin: 2px 0 0; color: #d5e6db; }
    .lf-sum dl { margin: 18px 0; }
    .lf-sum dl div { display: flex; justify-content: space-between; gap: 14px; padding: 9px 0; border-top: 1px solid #2b6343; }
    .lf-sum dt { font-weight: 400; color: #d5e6db; }
    .lf-sum dd { margin: 0; font-weight: 600; text-align: right; font-variant-numeric: tabular-nums; }
    .lf-sum .sd-btn { width: 100%; }
    .lf-sum button.sd-btn { background: #8ed60a; color: #063d20; }
    .lf-sum button.sd-btn:hover { background: #a5e83a; }
    .lf-sum button.sd-btn[disabled] { opacity: .65; }
    .lf-sum a.sd-btn { margin-top: 8px; background: none; color: #fff; }
    .lf-sum a.sd-btn:hover { background: #0b5a2f; }
    .lf-sum .small { margin-top: 14px; font-size: .9rem; }
    .lf-plan { max-height: 380px; overflow-y: auto; }
    .lf-plan th { position: sticky; top: 0; background: #fff; }
    .lf-plan td { padding: 9px 12px 9px 0; }
    .lf-photo { cursor: pointer; } .lf-photo:focus-within { outline: 3px solid #8ed60a; outline-offset: 3px; }
    #scan-status.lf-bad { color: #b42318; }
    #scan-modal [hidden] { display: none !important; }
    @media (max-width: 1199px) { .lf { grid-template-columns: minmax(0, 1fr); gap: 0; } .lf-sum { position: static; } }
    @media (max-width: 640px) {
        .lf-grid, .lf-grid.three { grid-template-columns: minmax(0, 1fr); }
        .lf-pick { flex-wrap: wrap; } .lf-pick > div, .lf-pick .sd-btn { flex: 1 1 100%; }
        .sd .lf-plan td::before { font-size: .88rem; }
    }
</style>
@endpush

@php
    $redo = session()->hasOldInput(); // the form comes back with errors
    $withCollateral = $redo ? (bool) old('has_collateral') : ! $own;
    $guarantors = array_values(is_array(old('guarantors')) && old('guarantors') ? old('guarantors') : [[]]);
    $bad = fn ($name) => $errors->has($name) ? 'aria-invalid="true"' : '';
@endphp

    @if ($errors->any())
        <div class="la-error" role="alert">
            <strong>{{ __('lf_errors') }}</strong>
            <ul class="mb-0 mt-1">@foreach (array_unique($errors->all()) as $error) <li>{{ $error }}</li> @endforeach</ul>
        </div>
    @endif

    <form class="lf" id="loan-form" action="{{ route($own ? 'member.loans.store' : 'admin.loans.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div>
            <section class="sd-box">
                <div class="lf-step"><b>1</b><div><h2>{{ __($own ? 'mb_need' : 'lf_member') }}</h2><p>{{ __($own ? 'mb_need_text' : 'lf_member_text') }}</p></div></div>
                @unless ($own)
                <div class="lf-pick">
                    <div>
                        <label for="member_search">{{ __('ad_member') }}</label>
                        <input type="search" id="member_search" role="combobox" aria-expanded="false" aria-controls="member_list" aria-autocomplete="list" autocomplete="off" required placeholder="{{ __('lf_member_hint') }}" {!! $bad('user_id') !!}>
                        <ul class="lf-list" id="member_list" role="listbox" aria-label="{{ __('ad_member') }}" hidden></ul>
                    </div>
                    <button type="button" class="sd-btn light" id="scan"><i class="fas fa-qrcode" aria-hidden="true"></i>{{ __('lf_scan') }}</button>
                </div>
                <input type="hidden" id="user_id" name="user_id" value="{{ old('user_id') }}">
                @error('user_id') <span class="lf-bad">{{ $message }}</span> @enderror
                <div class="lf-who" id="member_card" aria-live="polite" hidden><i class="fas fa-circle-check" aria-hidden="true"></i><div><strong></strong><span></span><span class="late"></span></div></div>
                @if ($members->isEmpty())
                    <p class="lf-hint">{{ __('lf_no_member') }} <a href="{{ route('admin.users.create') }}">{{ __('lf_add_member') }}</a></p>
                @endif
                @endunless

                <div class="lf-grid mt-4">
                    <label>{{ __('lf_amount') }}
                        <input type="number" id="amount_applied" name="amount_applied" value="{{ old('amount_applied') }}" min="10000" max="10000000" step="0.01" inputmode="decimal" required {!! $bad('amount_applied') !!}>
                        <span class="lf-hint">{{ __('lf_amount_hint') }}</span>
                    </label>
                    <label>{{ __('lf_purpose') }}
                        <textarea name="purpose" rows="3" maxlength="1000" required placeholder="{{ __('lf_purpose_hint') }}" {!! $bad('purpose') !!}>{{ old('purpose') }}</textarea>
                    </label>
                </div>
            </section>

            <section class="sd-box">
                <div class="lf-step"><b>2</b><div><h2>{{ __('lf_terms') }}</h2><p>{{ __($own ? 'mb_terms_text' : 'lf_terms_text') }}</p></div></div>
                <div class="lf-grid">
                    <label>{{ __('lf_method') }}
                        <select id="amortization_method" name="amortization_method">
                            @foreach (['pato_ndogo', 'french', 'flat_rate', 'constant_capital'] as $method)
                                <option value="{{ $method }}" @selected(old('amortization_method', 'pato_ndogo') === $method)>{{ __($method . '_method') }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>{{ __($own ? 'mb_frequency' : 'lf_frequency') }}
                        <select id="repayment_frequency" name="repayment_frequency">
                            @foreach (['daily', 'weekly', 'monthly'] as $frequency)
                                <option value="{{ $frequency }}" @selected(old('repayment_frequency', 'daily') === $frequency)>{{ __('lf_every_' . $frequency) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label><span id="duration_label"></span>
                        <input type="number" id="duration_value" name="duration_value" value="{{ old('duration_value', 30) }}" min="1" max="365" step="1" required {!! $bad('duration_value') !!}>
                    </label>
                    <label>{{ __('lf_rate') }}
                        <input type="number" id="interest_rate" name="interest_rate" value="{{ old('interest_rate', 10) }}" min="0" step="0.01" required {!! $bad('interest_rate') !!}>
                        <span class="lf-hint" id="rate_hint"></span>
                    </label>
                    @if ($own)
                    <div class="lf-wide" id="adjusted_row">
                        <input type="hidden" id="adjusted_daily_amount" name="adjusted_daily_amount" value="{{ old('adjusted_daily_amount') }}">
                        @if (old('keep_exact')) <input type="hidden" name="keep_exact" value="1"> @endif
                        <span class="lf-hint" id="adjusted_hint" aria-live="polite"></span>
                    </div>
                    @else
                    <label class="lf-wide" id="adjusted_row">{{ __('lf_adjusted') }}
                        <input type="number" id="adjusted_daily_amount" name="adjusted_daily_amount" value="{{ old('adjusted_daily_amount') }}" step="0.01" {!! $bad('adjusted_daily_amount') !!}>
                        @if (old('keep_exact')) <input type="hidden" name="keep_exact" value="1"> @endif
                        <span class="lf-hint" id="adjusted_hint" aria-live="polite"></span>
                    </label>
                    @endif
                </div>

                @unless ($own)
                <div class="lf-grid mt-3">
                    <label class="lf-check">
                        <input type="hidden" name="apply_late_penalty" value="0">
                        <input type="checkbox" id="apply_late_penalty" name="apply_late_penalty" value="1" @checked(old('apply_late_penalty', '1') === '1')>{{ __('lf_penalty') }}
                    </label>
                    <label id="penalty_row">{{ __('lf_penalty_amount') }}
                        <input type="number" name="late_penalty_amount" value="{{ old('late_penalty_amount', 2000) }}" min="0" step="1" required {!! $bad('late_penalty_amount') !!}>
                        <span class="lf-hint" id="penalty_hint"></span>
                    </label>
                </div>
                @endunless

                <details class="mt-3" id="plan" hidden>
                    <summary>{{ __('lf_plan') }}</summary>
                    <div class="lf-plan" tabindex="0">
                        <table>
                            <thead><tr><th>{{ __('lf_number') }}</th><th>{{ __('date') }}</th><th class="num">{{ __('lf_due') }}</th><th class="num">{{ __('lf_interest') }}</th><th class="num">{{ __('la_left') }}</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </details>
            </section>

            <section class="sd-box">
                <div class="lf-step"><b>3</b><div><h2>{{ __('lf_collateral') }}</h2><p>{{ __($own ? 'mb_collateral_text' : 'lf_collateral_text') }}</p></div></div>
                <label class="lf-check"><input type="checkbox" id="has_collateral" name="has_collateral" value="1" @checked($withCollateral)>{{ __($own ? 'mb_has_collateral' : 'lf_has_collateral') }}</label>
                <fieldset id="collateral" @disabled(! $withCollateral)>
                    <div class="lf-grid mt-2">
                        <label>{{ __('lf_collateral_type') }}
                            <select name="collateral_type" required {!! $bad('collateral_type') !!}>
                                <option value="">{{ __('lf_choose') }}</option>
                                @foreach (['land', 'vehicle', 'building', 'equipment', 'savings', 'other'] as $type)
                                    <option value="{{ $type }}" @selected(old('collateral_type') === $type)>{{ __($type) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>{{ __('lf_collateral_value') }}
                            <input type="number" name="collateral_value" value="{{ old('collateral_value') }}" min="1" step="0.01" required {!! $bad('collateral_value') !!}>
                        </label>
                        <label class="lf-wide">{{ __('lf_collateral_description') }}
                            <textarea name="collateral_description" rows="2" required placeholder="{{ __('lf_collateral_hint') }}" {!! $bad('collateral_description') !!}>{{ old('collateral_description') }}</textarea>
                        </label>
                    </div>
                </fieldset>
            </section>

            <section class="sd-box">
                <div class="lf-step"><b>4</b><div><h2>{{ __('lf_guarantors') }}</h2><p>{{ __($own ? 'mb_guarantors_text' : 'lf_guarantors_text') }}</p></div></div>
                <div id="guarantors" data-max="3" data-title="{{ __('lf_guarantor') }}">
                    @foreach ($guarantors as $i => $guarantor)
                        <div class="lf-row">
                            <div class="lf-row-top"><strong>{{ __('lf_guarantor') }} {{ $i + 1 }}</strong><button type="button" data-remove @if (count($guarantors) === 1) hidden @endif>{{ __('lf_remove') }}</button></div>
                            <div class="lf-grid">
                                @foreach ([['name', 'text', 255, true], ['phone', 'tel', 20, true], ['id_number', 'text', 50, true], ['relationship', 'text', 100, false], ['occupation', 'text', 100, false], ['email', 'email', 255, false]] as [$field, $type, $max, $required])
                                    <label>{{ __($own && $field === 'relationship' ? 'mb_relationship' : 'lf_g_' . $field) }} @unless ($required) <small>({{ __('lf_optional') }})</small> @endunless
                                        <input type="{{ $type }}" name="guarantors[{{ $i }}][{{ $field }}]" value="{{ $guarantor[$field] ?? '' }}" maxlength="{{ $max }}" @required($required) {!! $bad("guarantors.$i.$field") !!}>
                                    </label>
                                @endforeach
                                <label class="lf-wide">{{ __('lf_g_address') }} <small>({{ __('lf_optional') }})</small>
                                    <input type="text" name="guarantors[{{ $i }}][address]" value="{{ $guarantor['address'] ?? '' }}">
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="sd-btn light" data-add="guarantors"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('lf_add_guarantor') }}</button>
            </section>

            <section class="sd-box">
                <div class="lf-step"><b>5</b><div><h2>{{ __('lf_documents') }}</h2><p>{{ __($own ? 'mb_documents_text' : 'lf_documents_text') }}</p></div></div>
                @if ($errors->any() || session('error')) <p class="lf-bad mb-3">{{ __('lf_files_again') }}</p> @endif
                <div id="documents" data-max="10" data-title="{{ __('lf_document') }}">
                    <div class="lf-row">
                        <div class="lf-row-top"><strong>{{ __('lf_document') }} 1</strong><button type="button" data-remove hidden>{{ __('lf_remove') }}</button></div>
                        <div class="lf-grid">
                            <label>{{ __('lf_file') }}
                                <input type="file" name="documents[0]" accept=".pdf,.jpg,.jpeg,.png" @required(! $own)>
                                <span class="lf-hint">{{ __('lf_file_hint') }}</span>
                            </label>
                            <label>{{ __('lf_category') }}
                                <select name="document_categories[0]" @required(! $own)>
                                    <option value="">{{ __('lf_choose') }}</option>
                                    @foreach (['guarantor_id', 'collateral_photo', 'collateral_document', 'proof_of_income', 'bank_statement', 'application_form', 'other'] as $category)
                                        <option value="{{ $category }}">{{ __('document_category_' . $category) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>{{ __('lf_linked') }} <small>({{ __('lf_optional') }})</small>
                                <select name="document_guarantor[0]" data-guarantor><option value="">{{ __('not_linked_to_guarantor') }}</option></select>
                            </label>
                            <label>{{ __('lf_description') }} <small>({{ __('lf_optional') }})</small>
                                <input type="text" name="document_descriptions[0]" maxlength="255">
                            </label>
                        </div>
                    </div>
                </div>
                <button type="button" class="sd-btn light" data-add="documents"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('lf_add_document') }}</button>
            </section>
        </div>

        <aside class="lf-sum" aria-label="{{ __('lf_summary') }}">
            <h2>{{ __('lf_summary') }}</h2>
            <p class="big" id="sum_due">-</p>
            <p id="sum_times">{{ __('lf_summary_empty') }}</p>
            <dl id="sum_lines" hidden>
                <div><dt>{{ __('lf_amount_short') }}</dt><dd id="sum_amount"></dd></div>
                <div><dt>{{ __('lf_interest_total') }}</dt><dd id="sum_interest"></dd></div>
                <div id="sum_gap_row"><dt>{{ __('lf_gap') }}</dt><dd id="sum_gap"></dd></div>
                <div><dt>{{ __('lf_total') }}</dt><dd id="sum_total"></dd></div>
                <div><dt>{{ __('lf_first') }}</dt><dd id="sum_first"></dd></div>
                <div><dt>{{ __('lf_last') }}</dt><dd id="sum_last"></dd></div>
            </dl>
            <button type="submit" class="sd-btn mt-3" id="send">{{ __('lf_send') }}</button>
            <a class="sd-btn" href="{{ route($own ? 'member.loans.applications' : 'admin.loans.applications') }}">{{ __('cancel') }}</a>
            <p class="small">{{ __($own ? 'mb_after' : 'lf_after') }}</p>
        </aside>
    </form>

@unless ($own)
<div class="modal fade" id="scan-modal" tabindex="-1" aria-labelledby="scan-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content sd" style="padding-top: 0">
            <div class="modal-header">
                <h2 class="modal-title" id="scan-title">{{ __('lf_scan_title') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
            </div>
            <div class="modal-body">
                <div id="qr-reader"></div>
                <p class="mb-0 mt-3" id="scan-status" role="status"></p>
                <label class="d-block mt-3" hidden>{{ __('lf_scan_camera') }}<select class="form-select mt-1" id="scan-camera" style="min-height: 46px"></select></label>
            </div>
            <div class="modal-footer">
                <button type="button" class="sd-btn light" id="scan-again" hidden>{{ __('lf_scan_again') }}</button>
                <label class="sd-btn lf-photo" tabindex="-1"><i class="fas fa-image" aria-hidden="true"></i>{{ __('lf_scan_photo') }}<input type="file" id="scan-photo" accept="image/*" class="visually-hidden"></label>
            </div>
        </div>
    </div>
</div>
@endunless

@push('scripts')
@unless ($own) <script src="{{ asset('js/card-scanner.js') }}?v={{ filemtime(public_path('js/card-scanner.js')) }}"></script> @endunless
<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const text = {{ Js::from([
        'none' => __('lf_member_none'), 'choose' => __('lf_member_choose'), 'open' => __('lf_member_open'),
        'units' => ['daily' => __('lf_days'), 'weekly' => __('lf_weeks'), 'monthly' => __('lf_months')],
        'times' => ['daily' => __('lf_times_daily'), 'weekly' => __('lf_times_weekly'), 'monthly' => __('lf_times_monthly')],
        'penalty' => ['daily' => __('lf_penalty_daily'), 'weekly' => __('lf_penalty_weekly'), 'monthly' => __('lf_penalty_monthly')],
        'rateAuto' => __('lf_rate_auto'), 'rateYear' => __('lf_rate_year'),
        'exact' => __($own ? 'mb_rounded' : 'lf_adjusted_hint'), 'low' => __('lf_adjusted_low'), 'empty' => __('lf_summary_empty'),
        'number' => __('lf_number'), 'date' => __('date'), 'due' => __('lf_due'), 'interest' => __('lf_interest'), 'left' => __('la_left'),
        'unlinked' => __('not_linked_to_guarantor'), 'big' => __('lf_file_big'), 'heavy' => __('lf_files_heavy'),
        'camera' => __('lf_scan_help'), 'unknown' => __('lf_scan_unknown'), 'wait' => __('lf_scan_wait'), 'reading' => __('lf_scan_reading'),
        'photoError' => __('lf_scan_photo_error'), 'cameraName' => __('lf_scan_camera'),
        'cameraErrors' => ['NotAllowedError' => __('lf_scan_blocked'), 'NotFoundError' => __('lf_scan_none'), 'NotReadableError' => __('lf_scan_busy'), 'other' => __('lf_scan_error')],
    ]) }};
    const locale = document.documentElement.lang === 'en' ? 'en-GB' : 'fr-FR';
    const money = (amount) => Math.round(amount).toLocaleString('fr-FR').replace(/\s/g, '\u00a0') + '\u00a0CDF';
    const plain = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const fill = (sentence, values) => sentence.replace(/:([a-z]+)/g, (all, key) => values[key] ?? all);

    @unless ($own)
    const members = {{ Js::from($members->map(fn ($member) => ['id' => $member->id, 'name' => $member->name, 'number' => (string) $member->membership_number, 'phone' => (string) $member->phone_number, 'open' => $member->open_loans])->values()) }};
    // ---- Member: type a name, a number or a phone, or scan the card
    const search = $('member_search'), list = $('member_list');
    let found = [], active = -1;

    function choose(member) {
        $('user_id').value = member ? member.id : '';
        search.setCustomValidity(member ? '' : text.choose);
        $('member_card').hidden = !member;
        if (!member) return;
        search.value = member.name;
        search.removeAttribute('aria-invalid');
        const lines = $('member_card').querySelectorAll('strong, span');
        lines[0].textContent = member.name;
        lines[1].textContent = [member.number, member.phone].filter(Boolean).join(' · ');
        lines[2].textContent = member.open ? fill(text.open, { count: member.open }) : '';
        close();
    }
    function close() { list.hidden = true; active = -1; search.setAttribute('aria-expanded', 'false'); search.removeAttribute('aria-activedescendant'); }
    function mark(index) {
        active = index;
        [...list.children].forEach((item, i) => { item.setAttribute('aria-selected', i === index); if (i === index) item.scrollIntoView({ block: 'nearest' }); });
        search.setAttribute('aria-activedescendant', index < 0 ? '' : 'member-' + index);
    }
    function open() {
        const words = plain(search.value).split(/\s+/).filter(Boolean);
        found = members.filter((m) => words.every((word) => plain(m.name + ' ' + m.number + ' ' + m.phone).includes(word))).slice(0, 30);
        list.replaceChildren(...(found.length ? found.map((member, i) => {
            const item = document.createElement('li'), more = document.createElement('span');
            item.id = 'member-' + i; item.setAttribute('role', 'option'); item.setAttribute('aria-selected', 'false');
            item.textContent = member.name; more.textContent = [member.number, member.phone].filter(Boolean).join(' · ');
            item.append(more);
            item.addEventListener('mousedown', (event) => { event.preventDefault(); choose(member); });
            return item;
        }) : [Object.assign(document.createElement('li'), { textContent: text.none })]));
        list.hidden = false; active = -1; search.setAttribute('aria-expanded', 'true');
    }
    search.addEventListener('focus', () => { if (!$('user_id').value) open(); });
    search.addEventListener('input', () => { choose(null); open(); });
    search.addEventListener('blur', close);
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') return close();
        if (event.key === 'Enter') { event.preventDefault(); if (!list.hidden && found[Math.max(active, 0)]) choose(found[Math.max(active, 0)]); return; }
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        event.preventDefault();
        if (list.hidden) open();
        if (found.length) mark((active + (event.key === 'ArrowDown' ? 1 : -1) + found.length) % found.length);
    });
    choose(members.find((member) => String(member.id) === $('user_id').value) || null);

    // ---- Card scanner: the camera, or a photo of the card
    const modal = $('scan-modal'), status = $('scan-status'), cameras = $('scan-camera');
    let camera = null, session = 0;

    const say = (message, bad = false) => { status.textContent = message; status.className = 'mb-0 mt-3' + (bad ? ' lf-bad' : ''); };
    // The card carries the member number
    function read(code) {
        const number = plain(code).trim(), inside = (number.match(/mem-?\d+-?\d+/) || [])[0];
        const member = members.find((m) => m.number && [number, inside].includes(plain(m.number)));
        if (!member) return say(text.unknown, true);
        choose(member);
        bootstrap.Modal.getInstance(modal).hide();
    }
    function stop() { session++; if (camera) camera.stop(); camera = null; }
    async function start(chosen = '') {
        stop();
        const mine = session;
        $('scan-again').hidden = true;
        say(text.wait);
        try {
            const opened = await CardScanner.start($('qr-reader'), read, chosen);
            if (mine !== session) return opened.stop(); // closed in the meantime
            camera = opened;
            cameras.replaceChildren(...opened.cameras.map((device, i) => new Option(device.label || text.cameraName + ' ' + (i + 1), device.deviceId, false, device.deviceId === opened.deviceId)));
            cameras.parentElement.hidden = opened.cameras.length < 2;
            say(text.camera);
        } catch (error) {
            if (mine !== session) return;
            say(text.cameraErrors[error && error.name] || text.cameraErrors.other, true);
            $('scan-again').hidden = false;
        }
    }
    $('scan').addEventListener('click', () => bootstrap.Modal.getOrCreateInstance(modal).show());
    modal.addEventListener('shown.bs.modal', () => start());
    modal.addEventListener('hidden.bs.modal', stop);
    $('scan-again').addEventListener('click', () => start(cameras.value));
    cameras.addEventListener('change', () => start(cameras.value));

    $('scan-photo').addEventListener('change', async (event) => {
        const photo = event.target.files[0];
        event.target.value = '';
        if (!photo) return;
        stop();
        $('scan-again').hidden = false;
        say(text.reading);
        let code = null;
        try { code = await CardScanner.photo(photo); } catch (error) { /* not an image */ }
        if (code) read(code); else say(text.photoError, true);
    });
    @endunless

    // ---- Terms: the same rules as LoanApplication::calculateRepayment
    const method = $('amortization_method'), frequency = $('repayment_frequency'), duration = $('duration_value'), rate = $('interest_rate'), amount = $('amount_applied'), adjusted = $('adjusted_daily_amount');
    let ownAdjusted = adjusted.value !== '';
    const keepExact = @js((bool) old('keep_exact')); // request from WhatsApp: rounded by hand only

    function calculate() {
        const principal = parseFloat(amount.value) || 0, count = parseInt(duration.value) || 0, every = frequency.value;
        const pato = method.value === 'pato_ndogo', automatic = pato || (method.value === 'flat_rate' && every === 'daily');

        $('duration_label').textContent = text.units[every];
        duration.max = every === 'monthly' ? 60 : 365;
        if ($('penalty_hint')) $('penalty_hint').textContent = text.penalty[every];
        rate.readOnly = automatic;
        rate.max = pato ? 999 : 100;
        // 10% per month of 30 days
        if (automatic) rate.value = (count * { daily: 1, weekly: 7, monthly: 30 }[every] / 30 * 10).toFixed(2);
        $('rate_hint').textContent = automatic ? text.rateAuto : text.rateYear;
        $('adjusted_row').hidden = !pato; adjusted.disabled = !pato; adjusted.required = pato;

        const ready = principal > 0 && count > 0 && count <= +duration.max && rate.value !== '';
        $('sum_lines').hidden = $('plan').hidden = !ready;
        if (!ready) { $('sum_due').textContent = '-'; $('sum_times').textContent = text.empty; $('adjusted_hint').textContent = ''; if (!ownAdjusted) adjusted.value = ''; adjusted.setCustomValidity(''); return; }

        const annual = automatic ? count * { daily: 1, weekly: 7, monthly: 30 }[every] / 300 : parseFloat(rate.value) / 100;
        const periodic = annual / { daily: 365, weekly: 52, monthly: 12 }[every];
        const annuity = periodic > 0 ? principal * periodic * Math.pow(1 + periodic, count) / (Math.pow(1 + periodic, count) - 1) : principal / count;
        let balance = principal;
        const rows = Array.from({ length: count }, () => {
            let interest = automatic ? principal * annual / count : principal * periodic, capital = principal / count;
            if (method.value === 'french') { interest = balance * periodic; capital = annuity - interest; }
            if (method.value === 'constant_capital') interest = balance * periodic;
            balance -= capital;
            return { due: capital + interest, interest };
        });
        const exact = rows[0].due, interest = rows.reduce((sum, row) => sum + row.interest, 0);

        let gap = 0;
        if (pato) {
            if (!ownAdjusted) adjusted.value = keepExact ? exact.toFixed(2) : Math.ceil(Number(exact.toFixed(2)) / 100) * 100; // LoanApplication::roundedDailyAmount
            const kept = parseFloat(adjusted.value) || 0, low = kept < exact - 0.01;
            const shown = exact.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            adjusted.setCustomValidity(low ? fill(text.low, { amount: shown }) : '');
            $('adjusted_hint').textContent = fill(low ? text.low : text.exact, { amount: shown });
            $('adjusted_hint').className = low ? 'lf-bad' : 'lf-hint';
            gap = (kept - exact) * count;
            rows.forEach((row) => { row.due = kept; });
        }
        const total = rows.reduce((sum, row) => sum + row.due, 0);

        const day = (step) => {
            const date = new Date();
            if (every === 'monthly') date.setMonth(date.getMonth() + step); else date.setDate(date.getDate() + step * (every === 'weekly' ? 7 : 1));
            return date.toLocaleDateString(locale, { day: '2-digit', month: 'short', year: 'numeric' });
        };
        $('sum_due').textContent = money(rows[0].due);
        $('sum_times').textContent = fill(text.times[every], { count });
        $('sum_amount').textContent = money(principal);
        $('sum_interest').textContent = money(interest);
        $('sum_gap_row').hidden = Math.round(gap) <= 0;
        $('sum_gap').textContent = money(gap);
        $('sum_total').textContent = money(total);
        $('sum_first').textContent = day(1);
        $('sum_last').textContent = day(count);

        let left = total;
        $('plan').querySelector('tbody').replaceChildren(...rows.map((row, i) => {
            left -= row.due;
            const line = document.createElement('tr');
            [[text.number, i + 1], [text.date, day(i + 1)], [text.due, money(row.due)], [text.interest, money(row.interest)], [text.left, money(Math.max(0, left))]].forEach(([label, value], column) => {
                const cell = document.createElement('td');
                cell.dataset.label = label; cell.textContent = value; if (column > 1) cell.className = 'num';
                line.append(cell);
            });
            return line;
        }));
    }
    // An adjusted amount only suits the amount and duration it was chosen for
    [amount, duration, frequency, method].forEach((field) => field.addEventListener('input', () => { ownAdjusted = false; calculate(); }));
    rate.addEventListener('input', calculate);
    adjusted.addEventListener('input', () => { ownAdjusted = adjusted.value !== ''; calculate(); });
    calculate();

    @unless ($own)
    const penalty = $('apply_late_penalty');
    const togglePenalty = () => { $('penalty_row').hidden = !penalty.checked; $('penalty_row').querySelector('input').disabled = !penalty.checked; };
    penalty.addEventListener('change', togglePenalty); togglePenalty();
    @endunless
    $('has_collateral').addEventListener('change', (event) => { $('collateral').disabled = !event.target.checked; });

    // ---- Guarantors and documents: rows are numbered again after each change
    let ids = 0;
    function number(box) {
        const rows = [...box.children];
        rows.forEach((row, i) => {
            row.dataset.row ??= ++ids;
            row.querySelector('strong').textContent = box.dataset.title + ' ' + (i + 1);
            row.querySelector('[data-remove]').hidden = rows.length === 1;
            row.querySelectorAll('[name]').forEach((field) => { field.name = field.name.replace(/\[\d+\]/, '[' + i + ']'); });
        });
        document.querySelector('[data-add=' + box.id + ']').hidden = rows.length >= +box.dataset.max;
        link();
    }
    // Each document may belong to one of the guarantors typed above
    function link() {
        const guarantors = [...$('guarantors').children];
        document.querySelectorAll('[data-guarantor]').forEach((select) => {
            const kept = select.selectedOptions[0]?.dataset.row;
            select.replaceChildren(new Option(text.unlinked, ''), ...guarantors.map((row, i) => {
                const name = row.querySelector('input').value.trim();
                const option = new Option($('guarantors').dataset.title + ' ' + (i + 1) + (name ? ' : ' + name : ''), 'guarantor_' + i);
                option.dataset.row = row.dataset.row; option.selected = kept === row.dataset.row;
                return option;
            }));
        });
    }
    ['guarantors', 'documents'].forEach((id) => {
        const box = $(id);
        document.querySelector('[data-add=' + id + ']').addEventListener('click', () => {
            const row = box.firstElementChild.cloneNode(true);
            delete row.dataset.row;
            row.querySelectorAll('input, select').forEach((field) => { field.value = ''; field.removeAttribute('aria-invalid'); field.setCustomValidity(''); });
            box.append(row); number(box);
            row.querySelector('input').focus();
        });
        box.addEventListener('click', (event) => {
            if (event.target.closest('[data-remove]')) { event.target.closest('.lf-row').remove(); number(box); sizes(); }
        });
        number(box);
    });
    $('guarantors').addEventListener('change', link);

    // 15 MB per file, 90 MB for the whole request (the server refuses more than 100)
    function sizes() {
        let sum = 0;
        document.querySelectorAll('input[type=file]').forEach((field) => {
            const size = field.files[0]?.size || 0;
            sum += size;
            field.setCustomValidity(size > 15 * 1048576 ? text.big : sum > 90 * 1048576 ? text.heavy : '');
        });
    }
    $('documents').addEventListener('change', (event) => { if (event.target.type === 'file') { sizes(); event.target.reportValidity(); } });

    $('loan-form').addEventListener('submit', () => { $('send').disabled = true; });
    window.addEventListener('pageshow', () => { $('send').disabled = false; });
})();
</script>
@endpush
