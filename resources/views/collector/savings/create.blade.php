@extends('layouts.app')

@section('title', __('cp_saving') . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')

@php $type = old('transaction_type', request('type') === 'withdrawal' ? 'withdrawal' : 'deposit'); @endphp

@push('styles')
<style>
    .sn-sum .cp-sum { margin: 0; } .sn-sum .cp-sum div { display: block; } .sn-sum .cp-sum div:first-child { border: 0; padding-top: 0; }
    .sn-sum .cp-sum div dt { font-weight: 400; font-size: 1rem; color: var(--muted); } .sn-sum .cp-sum div dd { font: 700 1.5rem Montserrat, sans-serif; }
    .sn-sum .cp-sum div dd.la-warn { color: #b42318; } .sn-sum p { margin: 10px 0 0; }
    #amount { font-size: 1.35rem; font-weight: 700; } .fm .sd-btn:disabled { opacity: .5; cursor: not-allowed; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('cp_saving') }}</h1><p>{{ __('cp_saving_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('collector.transactions.index') }}"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i>{{ __('cp_records') }}</a>
    </div>

    @if ($errors->any())
        <div class="la-error" role="alert"><strong>{{ __('sn_errors') }}</strong><ul class="mb-0 mt-1">@foreach (array_unique($errors->all()) as $error) <li>{{ $error }}</li> @endforeach</ul></div>
    @endif

    @include('admin.partials.member-search', ['action' => 'collector.savings.create'])

    @if (! $member)
        @if ($search === '')
            <div class="sd-box">@include('admin.loans.partials.empty', ['action' => 'collector.savings.create', 'icon' => 'fa-piggy-bank', 'title' => __('sn_start'), 'text' => __('sn_start_text'), 'filtered' => false])</div>
        @endif
    @else
        <form class="fm" id="saving-form" method="POST" action="{{ route('collector.savings.store') }}">
            @csrf
            <input type="hidden" name="member_id" value="{{ $member->id }}">
            <div class="sd-box">
                <div class="fm-grid">
                    <fieldset class="fm-wide"><legend>{{ __('sn_what') }}</legend>
                        <div class="fm-choice">
                            @foreach (['deposit' => 'fa-arrow-down', 'withdrawal' => 'fa-arrow-up'] as $value => $icon)
                                <label class="fm-option"><input type="radio" name="transaction_type" value="{{ $value }}" @checked($type === $value)><i class="fas {{ $icon }}" aria-hidden="true"></i>{{ __("sn_{$value}") }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <x-field name="amount" type="number" :label="__('sn_amount')" min="1" max="10000000" step="0.01" inputmode="decimal" required autofocus />
                    <x-field name="transaction_date" type="date" :label="__('sn_date')" :value="today()->toDateString()" :max="today()->toDateString()" required />
                    <x-field name="payment_method" :label="__('payment_method')" value="cash" required :options="collect(['cash', 'mpesa', 'airtel_money', 'bank_transfer', 'cheque'])->mapWithKeys(fn ($method) => [$method => __($method)])" />
                    <div id="reference-row"><label for="transaction_reference">{{ __('pc_reference') }} <small>({{ __('pc_optional') }})</small></label><input class="fm-input" id="transaction_reference" name="transaction_reference" maxlength="255" placeholder="{{ __('pc_reference_hint') }}" value="{{ old('transaction_reference') }}"></div>
                    <x-field name="status" :label="__('sn_status')" value="completed" wide :options="['completed' => __('cp_saving_done'), 'pending' => __('cp_saving_later')]" />
                    <div class="fm-wide"><label for="notes">{{ __('sn_notes') }} <small>({{ __('pc_optional') }})</small></label><textarea class="fm-input" id="notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></div>
                </div>
                <div class="fm-send mt-4 mb-0"><button type="submit" class="sd-btn" id="save"><i class="fas fa-check" aria-hidden="true"></i>{{ __('sn_save') }}</button></div>
            </div>
            <aside class="sd-box fm-side sn-sum" aria-live="polite">
                <dl class="cp-sum"><div><dt>{{ __('sn_now') }}</dt><dd>{{ format_amount($balance) }} CDF</dd></div><div><dt>{{ __('sn_new') }}</dt><dd id="after">{{ format_amount($balance) }} CDF</dd></div></dl>
                <p id="note" class="la-sub"></p>
                @if ($waiting)<p class="ul-none">{{ __('sv_waiting') }} : {{ $waiting }}</p>@endif
            </aside>
        </form>
        <section class="sd-box">
            <h2>{{ __('sn_recent') }}</h2>
            @include('collector.partials.savings', ['none' => __('sn_recent_none')])
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/card-scanner.js') }}?v={{ filemtime(public_path('js/card-scanner.js')) }}"></script>
@if ($member)
<script>
    (function () {
        const form = document.getElementById('saving-form'), fields = form.elements, after = document.getElementById('after'), save = document.getElementById('save');
        const balance = {{ Js::from($balance) }}, text = {{ Js::from(['short' => __('sn_short'), 'later' => __('cp_later_note')]) }};
        function refresh() {
            const amount = Number(fields.amount.value) || 0, next = Number((balance + (fields.transaction_type.value === 'deposit' ? amount : -amount)).toFixed(2));
            after.textContent = next.toLocaleString('fr-FR').replace(/\s/g, '\u00a0') + '\u00a0CDF';
            after.classList.toggle('la-warn', next < 0);
            document.getElementById('note').textContent = next < 0 ? text.short : fields.status.value === 'pending' ? text.later : '';
            document.getElementById('reference-row').hidden = fields.payment_method.value === 'cash';
            save.disabled = next < 0;
        }
        form.addEventListener('input', refresh);
        form.addEventListener('submit', () => { save.disabled = true; }); // never record it twice
        window.addEventListener('pageshow', refresh);
        refresh();
    })();
</script>
@endif
@endpush
