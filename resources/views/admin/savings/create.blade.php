@extends('layouts.app')

@section('title', __('sn_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@include('partials.form-styles')

@php
    $area ??= 'admin'; // a treasurer's entries are approved at once
    $office = $area === 'admin';
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    $type = old('transaction_type', request('type') === 'withdrawal' ? 'withdrawal' : 'deposit');
@endphp

@push('styles')
<style>
    .sn-sum dl { margin: 0; } .sn-sum dl div { padding: 10px 0; } .sn-sum dl div + div { border-top: 1px solid var(--line); }
    .sn-sum dt { font-weight: 400; color: var(--muted); } .sn-sum dd { margin: 0; font: 700 1.5rem Montserrat, sans-serif; }
    .sn-sum dd.la-warn { color: #b42318; } .sn-sum p { margin: 10px 0 0; }
    #amount { font-size: 1.35rem; font-weight: 700; } .fm .sd-btn:disabled { opacity: .5; cursor: not-allowed; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('sn_title') }}</h1><p>{{ __('sn_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route($office ? 'admin.savings.index' : 'treasurer.savings.transactions') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('sn_back') }}</a>
    </div>

    @if ($errors->any())
        <div class="la-error" role="alert"><strong>{{ __('sn_errors') }}</strong><ul class="mb-0 mt-1">@foreach (array_unique($errors->all()) as $error) <li>{{ $error }}</li> @endforeach</ul></div>
    @endif

    @include('admin.partials.member-search', ['action' => "{$area}.savings.create"])

    @if (! $member)
        @if ($search === '')
            <div class="sd-box">@include('admin.loans.partials.empty', ['action' => "{$area}.savings.create", 'icon' => 'fa-piggy-bank', 'title' => __('sn_start'), 'text' => __('sn_start_text'), 'filtered' => false])</div>
        @endif
    @else
        <form class="fm" id="saving-form" method="POST" action="{{ route("{$area}.savings.store") }}">
            @csrf
            <input type="hidden" name="user_id" value="{{ $member->id }}">
            <div class="sd-box">
                <div class="fm-grid">
                    <fieldset class="fm-wide"><legend>{{ __('sn_what') }}</legend>
                        <div class="fm-choice">
                            @foreach (['deposit' => 'fa-arrow-down', 'withdrawal' => 'fa-arrow-up'] as $value => $icon)
                                <label class="fm-option"><input type="radio" name="transaction_type" value="{{ $value }}" @checked($type === $value)><i class="fas {{ $icon }}" aria-hidden="true"></i>{{ __("sn_{$value}") }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div><label for="amount">{{ __('sn_amount') }}</label><input class="fm-input" type="number" id="amount" name="amount" min="1" max="10000000" step="0.01" inputmode="decimal" required autofocus value="{{ old('amount') }}" @error('amount') aria-invalid="true" @enderror></div>
                    <div><label for="transaction_date">{{ __('sn_date') }}</label><input class="fm-input" type="date" id="transaction_date" name="transaction_date" required value="{{ old('transaction_date', today()->toDateString()) }}" @error('transaction_date') aria-invalid="true" @enderror></div>
                    @if ($office)<div class="fm-wide"><label for="status">{{ __('sn_status') }}</label><select class="fm-input" id="status" name="status">@foreach (['approved', 'pending'] as $value)<option value="{{ $value }}" @selected(old('status', 'approved') === $value)>{{ __("sn_{$value}") }}</option>@endforeach</select></div>@endif
                    <div class="fm-wide"><label for="notes">{{ __('sn_notes') }} <small>({{ __('pc_optional') }})</small></label><textarea class="fm-input" id="notes" name="notes" maxlength="500">{{ old('notes') }}</textarea></div>
                </div>
                <div class="fm-send mt-4 mb-0"><button type="submit" class="sd-btn" id="save"><i class="fas fa-check" aria-hidden="true"></i>{{ __('sn_save') }}</button></div>
            </div>
            <aside class="sd-box fm-side sn-sum" aria-live="polite">
                <dl><div><dt>{{ __('sn_now') }}</dt><dd>{{ $money($balance) }} CDF</dd></div><div><dt>{{ __('sn_new') }}</dt><dd id="after">{{ $money($balance) }} CDF</dd></div></dl>
                <p id="note" class="la-sub"></p>
                @if ($waiting)<p class="ul-none">{{ trans_choice($office ? 'sv_wait_note' : 'tz_waiting', $waiting, ['count' => $waiting]) }}</p>@endif
            </aside>
        </form>
        <section class="sd-box">
            <h2>{{ __('sn_recent') }}</h2>
            @if ($recent->isEmpty())<p class="sd-done">{{ __('sn_recent_none') }}</p>
            @else
                <table class="la-table mt-2">
                    <thead><tr><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th><th>{{ __('ph_by') }}</th></tr></thead>
                    <tbody>
                        @foreach ($recent as $transaction)
                            <tr>
                                <td data-label="{{ __('ph_when') }}">@if ($office || $transaction->recorded_by === auth()->id())<a href="{{ route("{$area}.savings.show", $transaction) }}">{{ $transaction->transaction_date->format('d/m/Y') }}</a>@else{{ $transaction->transaction_date->format('d/m/Y') }}@endif</td>
                                <td data-label="{{ __('sv_operation') }}">{{ __($transaction->transaction_type) }}</td>
                                <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ $transaction->transaction_type === 'deposit' ? '+' : '−' }} {{ $money($transaction->amount) }} CDF</strong></td>
                                <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $transaction->status === 'pending', 'off' => $transaction->status === 'rejected'])>{{ translate_status($transaction->status) }}</span></td>
                                <td data-label="{{ __('ph_by') }}">{{ $transaction->recorder?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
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
        const balance = {{ Js::from($balance) }}, text = {{ Js::from(['short' => __('sn_short'), 'later' => __('sn_later')]) }};
        function refresh() {
            const amount = Number(fields.amount.value) || 0, next = balance + (fields.transaction_type.value === 'deposit' ? amount : -amount);
            after.textContent = Math.round(next).toLocaleString('fr-FR').replace(/\s/g, '\u00a0') + '\u00a0CDF';
            after.classList.toggle('la-warn', next < 0);
            document.getElementById('note').textContent = next < 0 ? text.short : fields.status?.value === 'pending' ? text.later : '';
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
