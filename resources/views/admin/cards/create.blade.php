@extends('layouts.app')

@section('title', __('mk_pay_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@include('partials.form-styles')

@php
    $money = fn ($amount) => format_amount($amount) . ' CDF';
    $date = fn ($day) => $day->format('d/m/Y');
    if ($member) {
        $sellCard = $settings['price'] && $reason;
        // A booklet already paid must be printed before another one is sold for the same loan
        $forBooklet = $loans->filter(fn ($loan) => \App\Models\LoanBooklet::nextReason($loan->booklet));
        $asked = $forBooklet->firstWhere('id', (int) request('loan'));
        $loanId = (int) old('loan_id', $asked?->id ?? $forBooklet->first()?->id);
        $items = old('items', $asked || ! $sellCard ? ['booklet'] : ['card']);
    }
@endphp

@push('styles')
<style>
    .mk-sum dl { margin: 0; } .mk-sum dl div { padding: 10px 0; } .mk-sum dl div + div { border-top: 1px solid var(--line); }
    .mk-sum dt { font-weight: 400; color: var(--muted); } .mk-sum dd { margin: 0; font: 700 1.5rem Montserrat, sans-serif; }
    .mk-now { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; }
    .mk-now p { margin: 6px 0 0; color: var(--muted); }
    .mk-sum a { color: var(--green); font-weight: 600; }
    .mk-lost { display: flex !important; align-items: flex-start; gap: 12px; cursor: pointer; }
    .mk-lost input { flex: none; width: 20px; height: 20px; margin-top: 3px; accent-color: var(--green); }
    .mk-items { display: grid; gap: 14px; margin-bottom: 24px; }
    .mk-item { padding: 16px 18px; border: 1px solid var(--line); border-radius: 14px; }
    .mk-item:has(> label input:checked) { border-color: var(--green); background: #f1f7ec; }
    .fm .mk-item > label { display: flex; align-items: center; gap: 14px; margin: 0; cursor: pointer; }
    .mk-item > label input { flex: none; width: 22px; height: 22px; accent-color: var(--green); }
    .mk-item > label span { flex: 1; min-width: 0; } .mk-item small { display: block; font-weight: 400; color: var(--muted); }
    .fm .mk-item > label > b { white-space: nowrap; color: inherit; }
    .mk-item fieldset { margin: 14px 0 0; } .mk-item fieldset[hidden] { display: none; } .mk-item .mk-lost[hidden] { display: none !important; } .mk-item select + .mk-lost { margin-top: 14px; }
    .mk-book + .mk-book { margin-top: 18px; padding-top: 18px; border-top: 1px solid var(--line); }
    .mk-book .mk-wrong { flex-basis: 100%; margin-top: 0; padding-top: 0; border-top: 0; }
    .mk-wrong { margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--line); }
    .mk-wrong button { min-height: 44px; padding: 0; border: 0; background: none; color: #b42318; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('mk_pay_title') }}</h1><p>{{ __('mk_pay_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('admin.cards.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('mk_all_cards') }}</a>
    </div>

    @if ($errors->any())<div class="la-error" role="alert">{{ $errors->first() }}</div>@endif

    @include('admin.partials.member-search', ['action' => 'admin.cards.create'])

    @if (! $member)
        @if ($search === '')
            <div class="sd-box">@include('admin.loans.partials.empty', ['action' => 'admin.cards.create', 'icon' => 'fa-id-card', 'title' => __('mk_start'), 'text' => __('mk_start_text'), 'filtered' => false])</div>
        @endif
    @else
        @if ($card)
            <section class="sd-box">
                <div class="mk-now">
                    <div>
                        <h2>{{ __('mk_current') }}</h2>
                        <p>@include('admin.cards.state') · {{ __('mk_from_to', ['from' => $date($card->valid_from), 'to' => $date($card->expires_at)]) }}</p>
                        <p>{{ $card->printed_at ? __('mk_printed_on', ['date' => $date($card->printed_at)]) . ' · ' . trans_choice('mk_prints', $card->print_count, ['count' => $card->print_count]) : __('mk_not_printed') }}</p>
                    </div>
                    <div class="sd-actions">
                        @if ($card->printable())<a @class(['sd-btn', 'light' => $reason !== null]) href="{{ route('admin.users.pvc-card', $member) }}"><i class="fas fa-print" aria-hidden="true"></i>{{ __($reason === null ? 'mk_print' : 'mk_see') }}</a>@endif
                        <a class="sd-btn light" href="{{ route('admin.payments.receipt', $card->payment_transaction_id) }}"><i class="fas fa-receipt" aria-hidden="true"></i>{{ __('receipt') }}</a>
                    </div>
                </div>
                @if ($reason === null)
                    <form class="mk-wrong" method="POST" action="{{ route('admin.cards.cancel', $card) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('mk_cancel_sure', ['name' => $member->name, 'amount' => $money($card->price)])) }})">
                        @csrf
                        @method('DELETE')
                        <button type="submit">{{ __('mk_cancel') }}</button>
                    </form>
                @endif
            </section>
        @endif

        @if (! $settings['price'])
            <section class="sd-box"><h2>{{ __('mk_no_price_title') }}</h2><p>{{ __('mk_no_price') }}</p><a class="sd-btn" href="{{ route('admin.cards.index') }}#settings">{{ __('mk_set_price') }}</a></section>
        @endif
        @if ($sellCard || $forBooklet->isNotEmpty())
            <form class="fm" id="{{ $sellCard ? 'card-form' : 'booklet-form' }}" data-pay method="POST" action="{{ route('admin.cards.store') }}">
                @csrf
                <input type="hidden" name="user_id" value="{{ $member->id }}">
                <input type="hidden" name="price" value="{{ $settings['price'] }}">
                <input type="hidden" name="booklet_price" value="{{ $bookletPrice }}">
                <div class="sd-box">
                    <h2>{{ __('bkt_what') }}</h2>
                    <p class="fm-intro">{{ __($sellCard && $forBooklet->isNotEmpty() ? 'bkt_one_or_both' : ($sellCard ? "mk_reason_{$reason}_text" : 'bkt_only')) }}</p>
                    <div class="mk-items">
                        @if ($sellCard)
                            <div class="mk-item">
                                <label><input type="checkbox" name="items[]" value="card" data-price="{{ $settings['price'] }}" @checked(in_array('card', $items, true))><span><strong>{{ __('mk_card') }}</strong><small>{{ __("mk_reason_{$reason}") }} · {{ __('mk_new_end') }} {{ $date($expires) }}</small></span><b>{{ $money($settings['price']) }}</b></label>
                                @if ($reason === 'replacement')<fieldset data-for="card"><label class="mk-lost"><input type="checkbox" name="lost" value="1" required @checked(old('lost'))><span>{{ __('mk_lost') }}</span></label></fieldset>@endif
                            </div>
                        @endif
                        @if ($forBooklet->isNotEmpty())
                            <div class="mk-item">
                                <label><input type="checkbox" name="items[]" value="booklet" data-price="{{ $bookletPrice }}" @checked(in_array('booklet', $items, true))><span><strong>{{ __('bkt_title') }}</strong><small>{{ __('bkt_what_text') }}</small></span><b>{{ $money($bookletPrice) }}</b></label>
                                <fieldset data-for="booklet">
                                    <label for="loan_id">{{ __('bkt_loan') }}</label>
                                    <select class="fm-input" id="loan_id" name="loan_id">@foreach ($forBooklet as $loan)<option value="{{ $loan->id }}" data-again="{{ $loan->booklet ? 1 : 0 }}" @selected($loan->id === $loanId)>{{ $loan->application_number }} · {{ $money($loan->amount_approved ?: $loan->amount_applied) }}</option>@endforeach</select>
                                    <label class="mk-lost" id="booklet-lost"><input type="checkbox" name="booklet_lost" value="1" @checked(old('booklet_lost'))><span>{{ __('bkt_lost') }}</span></label>
                                </fieldset>
                            </div>
                        @endif
                    </div>
                    <div class="fm-grid">
                        <fieldset class="fm-wide"><legend>{{ __('payment_method') }}</legend>
                            <div class="fm-choice">
                                @foreach ($methods as $method)<label class="fm-option"><input type="radio" name="payment_method" value="{{ $method }}" @checked(old('payment_method', 'cash') === $method)>{{ __($method) }}</label>@endforeach
                            </div>
                        </fieldset>
                        <div class="fm-wide"><label for="reference_number">{{ __('reference_number') }} <small>({{ __('pc_optional') }})</small></label><input class="fm-input" id="reference_number" name="reference_number" maxlength="100" autocomplete="off" value="{{ old('reference_number') }}"></div>
                    </div>
                    <div class="fm-send mt-4 mb-0"><button type="submit" class="sd-btn" id="save"><i class="fas fa-check" aria-hidden="true"></i>{{ __('bkt_receive') }}</button></div>
                </div>
                <aside class="sd-box fm-side mk-sum">
                    <dl><div><dt>{{ __('mk_to_pay') }}</dt><dd id="pay-total" aria-live="polite">{{ $money((in_array('card', $items, true) && $sellCard ? $settings['price'] : 0) + (in_array('booklet', $items, true) ? $bookletPrice : 0)) }}</dd></div></dl>
                    <p class="fm-help">{{ __('bkt_receipts') }} <a href="{{ route('admin.cards.index') }}#settings">{{ __('bkt_change') }}</a></p>
                </aside>
            </form>
        @endif

        @if ($booklets->isNotEmpty())
            <section class="sd-box">
                <h2>{{ __('bkt_paid_list') }}</h2>
                @foreach ($booklets as $booklet)
                    <div class="mk-now mk-book">
                        <div>
                            <strong>{{ $booklet->loanApplication->application_number }}</strong> @if ($booklet->cancelled_at)<span class="sd-state off">{{ __('mk_cancelled') }}</span>@elseif (! $booklet->printed_at)<span class="sd-state pending">{{ __('mk_state_to_print') }}</span>@endif
                            <p>{{ __("bkt_reason_{$booklet->reason}") }} · {{ $money($booklet->price) }} · {{ $date($booklet->created_at) }} · <a href="{{ route('admin.payments.receipt', $booklet->payment_transaction_id) }}">{{ $booklet->payment->receipt_number }}</a></p>
                            <p>{{ $booklet->printed_at ? __('bkt_printed_on', ['date' => $date($booklet->printed_at)]) . ' · ' . trans_choice('bkt_prints', $booklet->print_count, ['count' => $booklet->print_count]) : '' }}</p>
                        </div>
                        @unless ($booklet->cancelled_at)<div class="sd-actions">@include('admin.cards.booklet-links')</div>@endunless
                        @if (! $booklet->cancelled_at && ! $booklet->printed_at)
                            <form class="mk-wrong" method="POST" action="{{ route('admin.booklets.cancel', $booklet) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('mk_cancel_sure', ['name' => $member->name, 'amount' => $money($booklet->price)])) }})">@csrf @method('DELETE')<button type="submit">{{ __('mk_cancel') }}</button></form>
                        @endif
                    </div>
                @endforeach
                <p class="fm-help">{{ __('bkt_how') }}</p>
            </section>
        @endif

        @if ($cards->isNotEmpty())
            <section class="sd-box">
                <h2>{{ __('mk_history') }}</h2>
                <table class="la-table">
                    <thead><tr><th>{{ __('mk_paid_on') }}</th><th>{{ __('mk_what') }}</th><th>{{ __('mk_validity') }}</th><th class="num">{{ __('mk_price_paid') }}</th><th>{{ __('ph_by') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                    <tbody>
                        @foreach ($cards as $old)
                            <tr>
                                <td data-label="{{ __('mk_paid_on') }}"><div>{{ $date($old->created_at) }}<span class="la-sub"><a href="{{ route('admin.payments.receipt', $old->payment_transaction_id) }}">{{ $old->payment->receipt_number }}</a></span></div></td>
                                <td data-label="{{ __('mk_what') }}">{{ __("mk_reason_{$old->reason}") }}</td>
                                <td data-label="{{ __('mk_validity') }}">{{ __('mk_from_to', ['from' => $date($old->valid_from), 'to' => $date($old->expires_at)]) }}</td>
                                <td data-label="{{ __('mk_price_paid') }}" class="num"><strong class="money">{{ $money($old->price) }}</strong></td>
                                <td data-label="{{ __('ph_by') }}">{{ $old->payment->recorder?->name ?? '-' }}</td>
                                <td data-label="{{ __('sd_status') }}">@if ($old->cancelled_at)<span class="sd-state off">{{ __('mk_cancelled') }}</span>@elseif ($old->is($card))@include('admin.cards.state')@else<span class="sd-state off">{{ __('mk_former') }}</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/card-scanner.js') }}?v={{ filemtime(public_path('js/card-scanner.js')) }}"></script>
<script>
    // Never record the same payment twice
    const pay = document.querySelector('[data-pay]');
    if (pay) {
        const loan = pay.querySelector('#loan_id'), lost = pay.querySelector('#booklet-lost'), save = document.getElementById('save');
        const show = () => {
            const chosen = [...pay.querySelectorAll('[name="items[]"]:checked')];
            pay.querySelectorAll('[data-for]').forEach((part) => { part.hidden = part.disabled = !chosen.some((item) => item.value === part.dataset.for); });
            if (loan) { lost.hidden = loan.selectedOptions[0].dataset.again !== '1'; lost.querySelector('input').required = !lost.hidden; }
            document.getElementById('pay-total').textContent = new Intl.NumberFormat('fr-FR').format(chosen.reduce((sum, item) => sum + Number(item.dataset.price), 0)) + ' CDF';
            save.disabled = !chosen.length;
        };
        pay.addEventListener('change', show);
        show();
    }
    pay?.addEventListener('submit', () => { document.getElementById('save').disabled = true; });
    window.addEventListener('pageshow', () => { const save = document.getElementById('save'); if (save) save.disabled = !pay.querySelector('[name="items[]"]:checked'); });
</script>
@endpush
