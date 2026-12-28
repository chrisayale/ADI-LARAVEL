@extends('layouts.app')

@section('title', __('pc_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@include('partials.form-styles')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    $owed = fn ($repayments) => $repayments->sum(fn ($repayment) => max(0, $repayment->effective_amount_due - $repayment->amount_paid));
    $all = $loans->flatMap->repayments;
    $late = $all->filter(fn ($repayment) => $repayment->due_date < today());
    // Ready to record: what is late or due today on the first loan concerned, else its next installment
    $first = $loans->first(fn ($loan) => $loan->repayments->first()->due_date <= today()) ?? $loans->first();
    $ready = $first ? ($first->repayments->filter(fn ($repayment) => $repayment->due_date <= today())->pluck('id')->all() ?: [$first->repayments->first()->id]) : [];
    $ticked = session()->hasOldInput() ? array_map('intval', (array) old('repayment_ids')) : $ready;
@endphp

@push('styles')
<style>
    .pc .la-table td:first-child { width: 52px; }
    .pc input[type=checkbox] { width: 24px; height: 24px; accent-color: var(--green); cursor: pointer; }
    .pc tr:has(:checked) { background: #f4faeb; }
    .pc label.pc-all { display: inline-flex; align-items: center; gap: 12px; min-height: 44px; margin: 0; cursor: pointer; }
    .pc-pen { margin: 12px 0 0; padding: 12px 16px; border-radius: 10px; background: #fff7dd; color: #6b5100; }
    .pc .fm-side dl { margin: 14px 0 18px; } .pc .fm-side dl div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--line); }
    .pc .fm-side dt { font-weight: 400; color: var(--muted); } .pc .fm-side dd { margin: 0; font-weight: 700; white-space: nowrap; }
    .pc .fm-side p { margin: 0 0 16px; } .pc .fm-side .sd-btn { width: 100%; } .pc .sd-btn:disabled { opacity: .5; cursor: not-allowed; }
    .pc #amount { font-size: 1.35rem; font-weight: 700; }
    #overpaymentHint { display: block; margin-top: 6px; } #overpaymentHint.text-info { color: #0b5a2f !important; } #overpaymentHint.text-danger { color: #b42318 !important; }
    @media (max-width: 640px) { .sd .pc .la-table td:first-child { width: auto; display: flex; } .sd .pc .la-table td:first-child::before { content: attr(data-label); color: #17231c; font-weight: 700; } }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('pc_title') }}</h1><p>{{ __('pc_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('admin.payments.history') }}"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i>{{ __('pc_history') }}</a>
    </div>

    @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif

    @include('admin.partials.member-search', ['action' => 'admin.payments.collect'])

    @if ($member)
        @include('admin.loans.partials.figures', ['figures' => [
            __('pc_left') => [$owed($all), 'CDF'],
            __('pc_late') => [$owed($late), 'CDF'],
            __('pc_savings') => [$savings, 'CDF'],
        ], 'errors' => new \Illuminate\Support\ViewErrorBag])

        @if ($loans->isEmpty())
            <div class="sd-box">@include('admin.loans.partials.empty', ['action' => 'admin.payments.collect', 'icon' => 'fa-circle-check', 'title' => __('pc_no_loan'), 'text' => __('pc_no_loan_text'), 'filtered' => false])</div>
        @else
            <div class="fm pc">
                <div>
                    @foreach ($loans as $loan)
                        <section class="sd-box">
                            <div class="sd-top">
                                <div><h2>{{ __('pc_loan', ['number' => $loan->application_number ?? $loan->id]) }}</h2><span class="la-sub">{{ trans_choice('pc_installments', $loan->repayments->count(), ['count' => $loan->repayments->count()]) }} · {{ $money($owed($loan->repayments)) }} CDF</span></div>
                                <label class="pc-all"><input type="checkbox" class="select-all" data-loan="{{ $loan->id }}">{{ __('pc_all') }}</label>
                            </div>
                            <table class="la-table">
                                <thead><tr><th></th><th>{{ __('pc_date') }}</th><th class="num">{{ __('pc_planned') }}</th><th class="num">{{ __('pc_paid') }}</th><th class="num">{{ __('pc_balance') }}</th></tr></thead>
                                <tbody>
                                    @foreach ($loan->repayments as $repayment)
                                        @php $balance = round(max(0, $repayment->effective_amount_due - $repayment->amount_paid), 2); $days = (int) round($repayment->due_date->copy()->startOfDay()->diffInDays(today())); @endphp
                                        @continue($balance <= 0)
                                        <tr>
                                            <td data-label="{{ __('ph_number', ['number' => $repayment->installment_number]) }}"><input type="checkbox" class="repayment-checkbox loan-{{ $loan->id }}" name="repayment_ids[]" form="payment-form" value="{{ $repayment->id }}" data-amount="{{ $balance }}" data-loan="{{ $loan->id }}" aria-label="{{ __('pc_pick', ['number' => $repayment->installment_number]) }}" @checked(in_array($repayment->id, $ticked))></td>
                                            <td data-label="{{ __('pc_date') }}"><div>{{ $repayment->due_date->format('d/m/Y') }}
                                                @if ($repayment->due_date < today())<br><span class="ul-late">{{ __('lo_late_since', ['count' => $days]) }}</span>@elseif ($repayment->due_date->isToday())<span class="la-sub">{{ __('pc_is_today') }}</span>@endif</div></td>
                                            <td data-label="{{ __('pc_planned') }}" class="num">{{ $money($repayment->effective_amount_due) }}</td>
                                            <td data-label="{{ __('pc_paid') }}" class="num">{{ $money($repayment->amount_paid) }}</td>
                                            <td data-label="{{ __('pc_balance') }}" class="num"><strong class="money">{{ $money($balance) }} CDF</strong></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @if ($loan->repayments->sum('unpaid_penalty') > 0)<p class="pc-pen">{{ __('pc_penalties', ['amount' => $money($loan->repayments->sum('unpaid_penalty'))]) }}</p>@endif
                        </section>
                    @endforeach
                </div>
                <form class="sd-box fm-side" id="payment-form" method="POST" action="{{ route('admin.payments.process') }}">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $member->id }}">
                    <h2>{{ __('pc_form') }}</h2>
                    <dl><div><dt>{{ __('pc_selected') }}</dt><dd id="count">0</dd></div><div><dt>{{ __('pc_total') }}</dt><dd id="total">0 CDF</dd></div></dl>
                    <p><label for="amount">{{ __('pc_received') }}</label><input class="fm-input" type="number" id="amount" name="amount" step="0.01" min="0.01" inputmode="decimal" required value="{{ old('amount') }}">@include('partials.overpayment-hint')</p>
                    <p><label for="payment_method">{{ __('payment_method') }}</label><select class="fm-input" id="payment_method" name="payment_method" required>@foreach (['cash', 'mobile_money', 'bank_transfer'] as $method)<option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ __($method) }}</option>@endforeach</select></p>
                    <p id="reference-row"><label for="reference_number">{{ __('pc_reference') }} <small>({{ __('pc_optional') }})</small></label><input class="fm-input" id="reference_number" name="reference_number" maxlength="100" placeholder="{{ __('pc_reference_hint') }}" value="{{ old('reference_number') }}"></p>
                    <p><label for="notes">{{ __('pc_notes') }} <small>({{ __('pc_optional') }})</small></label><input class="fm-input" id="notes" name="notes" maxlength="500" value="{{ old('notes') }}"></p>
                    <button type="submit" class="sd-btn" id="save" disabled><i class="fas fa-check" aria-hidden="true"></i>{{ __('pc_save') }}</button>
                </form>
            </div>
        @endif
    @elseif ($search === '')
        @include('admin.loans.partials.figures', ['figures' => [
            __('pc_today') => [$receivedToday, 'CDF'],
            __('pc_count') => $paymentsToday,
            __('pc_expected') => [$expected, 'CDF'],
            __('pc_people') => $dueCount,
        ], 'errors' => new \Illuminate\Support\ViewErrorBag])
        <section class="sd-box">
            <h2>{{ __('pc_due') }}</h2>
            @if ($dueLoans->isEmpty())<p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('pc_due_none') }}</p>
            @else
                @if ($dueCount > $dueLoans->count())<p class="ul-count">{{ __('pc_due_more', ['shown' => $dueLoans->count(), 'total' => $dueCount]) }}</p>@endif
                <table class="la-table">
                    <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('zone') }}</th><th>{{ __('pc_date') }}</th><th class="num">{{ __('pc_amount_due') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                    <tbody>
                        @foreach ($dueLoans as $loan)
                            <tr>
                                <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('admin.users.show', $loan->user_id) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $loan->user?->membership_number }}</span></div></td>
                                <td data-label="{{ __('zone') }}">{{ $loan->user?->zone?->name ?? '-' }}</td>
                                <td data-label="{{ __('pc_date') }}">@if ($loan->late_days)<div><span class="ul-late">{{ __('lo_late_since', ['count' => $loan->late_days]) }}</span><span class="la-sub">{{ __('pc_since', ['date' => \Carbon\Carbon::parse($loan->late_since)->format('d/m/Y')]) }}</span></div>@else{{ __('pc_is_today') }}@endif</td>
                                <td data-label="{{ __('pc_amount_due') }}" class="num"><strong class="money">{{ $money($loan->due_now) }} CDF</strong></td>
                                <td><div class="la-acts"><a class="sd-btn light" href="{{ route('admin.payments.collect', ['user_id' => $loan->user_id]) }}" aria-label="{{ __('pc_collect') }} {{ $loan->user?->name }}">{{ __('pc_collect') }}</a></div></td>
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
@if ($loans->isNotEmpty())
<script>
    (function () {
        const $id = (id) => document.getElementById(id), boxes = [...document.querySelectorAll('.repayment-checkbox')], alls = [...document.querySelectorAll('.select-all')];
        const amount = $id('amount'), save = $id('save'), money = (value) => Math.round(value).toLocaleString('fr-FR').replace(/\s/g, '\u00a0');
        let typed = amount.value !== ''; // an amount typed by hand is never replaced

        function refresh() {
            const chosen = boxes.filter(box => box.checked), total = Number(chosen.reduce((sum, box) => sum + Number(box.dataset.amount), 0).toFixed(2));
            if (!typed) amount.value = total || '';
            const value = Number(amount.value) || 0, balance = loanBalance(chosen.map(box => box.dataset.loan));
            $id('count').textContent = chosen.length;
            $id('total').textContent = money(total) + '\u00a0CDF';
            alls.forEach(all => { const own = boxes.filter(box => box.dataset.loan === all.dataset.loan); all.checked = own.every(box => box.checked); all.indeterminate = !all.checked && own.some(box => box.checked); });
            showOverpaymentHint(value, total, balance); // the excess goes to the next installments
            save.disabled = !(value > 0 && chosen.length && value <= balance);
            save.title = chosen.length ? '' : {{ Js::from(__('pc_tick')) }};
        }
        // One payment is for one loan: ticking another loan leaves the first one
        const only = (loan) => boxes.forEach(box => { if (box.dataset.loan !== loan) box.checked = false; });
        boxes.forEach(box => box.addEventListener('change', () => { if (box.checked) only(box.dataset.loan); refresh(); }));
        alls.forEach(all => all.addEventListener('change', () => { only(all.dataset.loan); boxes.forEach(box => { if (box.dataset.loan === all.dataset.loan) box.checked = all.checked; }); refresh(); }));
        amount.addEventListener('input', () => { typed = amount.value !== ''; refresh(); });
        const method = $id('payment_method'), reference = () => { $id('reference-row').hidden = method.value === 'cash'; };
        method.addEventListener('change', reference); reference();
        $id('payment-form').addEventListener('submit', (event) => {
            if (!confirm({{ Js::from(__('pc_sure', ['name' => $member?->name])) }}.replace(':amount', money(Number(amount.value))))) { event.preventDefault(); return; }
            save.disabled = true; // never record the same payment twice
        });
        window.addEventListener('pageshow', refresh);
        refresh();
    })();
</script>
@endif
@endpush
