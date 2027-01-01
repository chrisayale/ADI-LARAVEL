@extends('layouts.app')

@section('title', __('pc_title') . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')

@php
    // One payment is for one loan. Ready to record: what is late or due today on the first loan concerned, else its next installment
    $open = $loans->mapWithKeys(fn ($loan) => [$loan->id => $loan->repayments->filter(fn ($repayment) => $repayment->collectable_amount > 0)->values()]);
    $isNow = fn ($repayment) => $repayment->due_date <= today();
    $first = $open->first(fn ($repayments) => $isNow($repayments->first())) ?? $open->first();
    $ready = $first ? ($first->filter($isNow)->pluck('id')->all() ?: [$first->first()->id]) : [];
    $ticked = session()->hasOldInput() ? array_map('intval', (array) old('repayment_ids')) : $ready;
@endphp

@push('styles')
<style>
    .pc input[type=checkbox] { flex: none; width: 24px; height: 24px; accent-color: var(--green); cursor: pointer; }
    .pc label.pc-all { display: inline-flex; align-items: center; gap: 12px; min-height: 44px; margin: 0; cursor: pointer; }
    .cp-list { list-style: none; margin: 10px 0 0; padding: 0; }
    .cp-list li { border-top: 1px solid var(--line); }
    .cp-list li:has(:checked) { background: #f4faeb; }
    .fm .cp-list label { display: flex; align-items: center; gap: 16px; margin: 0; padding: 12px 10px; min-height: 60px; font-weight: 400; cursor: pointer; }
    .cp-list label > span { flex: 1; display: flex; flex-wrap: wrap; align-items: center; gap: 2px 12px; }
    .cp-list small { color: var(--muted); font-size: .9rem; } .cp-list small.la-warn { color: #b42318; }
    .cp-list .cp-money { flex: none; flex-direction: column; align-items: flex-end; text-align: right; }
    .cp-note { margin: 0 10px 10px 50px; padding: 10px 14px; border-radius: 10px; background: #f1f5f2; overflow-wrap: anywhere; }
    .pc details > summary { display: flex; align-items: center; min-height: 44px; color: var(--green); font-weight: 600; cursor: pointer; }
    .cp-list details { margin: 0 10px 0 50px; } .cp-list details form { padding-bottom: 14px; }
    .cp-more { border-top: 1px solid var(--line); }
    .pc .fm-side p { margin: 0 0 16px; } .pc .fm-side .sd-btn { width: 100%; } .pc .sd-btn:disabled { opacity: .5; cursor: not-allowed; }
    .pc .cp-sum { margin: 14px 0 18px; }
    .pc #amount { font-size: 1.35rem; font-weight: 700; }
    @media (max-width: 480px) { .cp-list label > span:not(.cp-money) { flex-direction: column; align-items: flex-start; } .cp-list .cp-note, .cp-list details { margin-left: 10px; } }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('pc_title') }}</h1><p>{{ __('pc_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('collector.transactions.index') }}"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i>{{ __('cp_records') }}</a>
    </div>

    @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif

    @include('admin.partials.member-search', ['action' => 'collector.payments.collect'])

    @if ($member)
        @includeWhen($loans->isNotEmpty(), 'admin.loans.partials.figures', ['figures' => [
            __('pc_paid') => [$owed['paid'], 'CDF', 'exact' => true],
            __('pc_balance') => [$owed['remaining'], 'CDF', 'exact' => true],
            __('cp_penalties') => [$owed['penalties'], 'CDF', 'exact' => true],
            __('cp_total') => [$owed['total'], 'CDF', 'exact' => true],
        ], 'errors' => new \Illuminate\Support\ViewErrorBag])
        <div class="sd-actions cp-buttons" style="margin-bottom: 24px">
            <a class="sd-btn light" href="{{ route('collector.members.show', $member) }}">{{ __('cp_see_member') }}</a>
            @if (offers('savings'))<a class="sd-btn light" href="{{ route('collector.savings.create', ['user_id' => $member->id]) }}">{{ __('pn_saving') }}</a>@endif
        </div>

        @if ($loans->isEmpty())
            <div class="sd-box">@include('admin.loans.partials.empty', ['action' => 'collector.payments.collect', 'icon' => 'fa-circle-check', 'title' => __('pc_no_loan'), 'text' => __('pc_no_loan_text'), 'filtered' => false])</div>
        @else
            <div class="fm pc">
                <div>
                    @foreach ($loans as $loan)
                        @php
                            // On a phone, the payment must not be under thirty future installments
                            $lines = $open[$loan->id];
                            [$now, $later] = $lines->partition(fn ($line) => $isNow($line) || $line->id === $lines->first(fn ($next) => ! $isNow($next))?->id);
                        @endphp
                        <section class="sd-box">
                            <div class="sd-top">
                                <div><h2>{{ __('pc_loan', ['number' => $loan->application_number ?? $loan->id]) }}</h2><span class="la-sub">{{ trans_choice('cp_dues_count', $lines->count(), ['count' => $lines->count()]) }} · {{ format_amount($lines->sum('collectable_amount')) }} CDF</span></div>
                                <label class="pc-all"><input type="checkbox" class="select-all" data-loan="{{ $loan->id }}">{{ __('pc_all') }}</label>
                            </div>
                            <ul class="cp-list">@foreach ($now as $repayment)@include('collector.partials.installment')@endforeach</ul>
                            @if ($later->isNotEmpty())
                                <details class="cp-more" @if ($later->contains(fn ($line) => in_array($line->id, $ticked))) open @endif>
                                    <summary>{{ trans_choice('cp_more_dues', $later->count(), ['count' => $later->count()]) }}</summary>
                                    <ul class="cp-list">@foreach ($later as $repayment)@include('collector.partials.installment')@endforeach</ul>
                                </details>
                            @endif
                        </section>
                    @endforeach
                </div>
                <form class="sd-box fm-side" id="payment-form" method="POST" action="{{ route('collector.payments.process') }}">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $member->id }}">
                    <h2>{{ __('pc_form') }}</h2>
                    <dl class="cp-sum"><div><dt>{{ __('pc_selected') }}</dt><dd id="count">0</dd></div><div><dt>{{ __('pc_total') }}</dt><dd id="total">0 CDF</dd></div></dl>
                    <p><label for="amount">{{ __('pc_received') }}</label><input class="fm-input" type="number" id="amount" name="amount" step="0.01" min="0.01" inputmode="decimal" required value="{{ old('amount') }}">@include('partials.overpayment-hint')</p>
                    <p><label for="payment_method">{{ __('payment_method') }}</label><select class="fm-input" id="payment_method" name="payment_method" required>@foreach (['cash', 'mpesa', 'airtel_money', 'bank_transfer', 'cheque'] as $method)<option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ __($method) }}</option>@endforeach</select></p>
                    <p id="reference-row"><label for="reference_number">{{ __('pc_reference') }} <small>({{ __('pc_optional') }})</small></label><input class="fm-input" id="reference_number" name="reference_number" maxlength="100" placeholder="{{ __('pc_reference_hint') }}" value="{{ old('reference_number') }}"></p>
                    <p><label for="notes">{{ __('pc_notes') }} <small>({{ __('pc_optional') }})</small></label><input class="fm-input" id="notes" name="notes" maxlength="500" value="{{ old('notes') }}"></p>
                    <button type="submit" class="sd-btn" id="save" disabled><i class="fas fa-check" aria-hidden="true"></i>{{ __('pc_save') }}</button>
                </form>
            </div>
        @endif
    @elseif ($search === '')
        @if ($zones->isEmpty())
            @include('collector.partials.no-zone')
        @else
            @include('admin.loans.partials.figures', ['figures' => [
                __('cp_repaid_today') => [$today['repaid'], 'CDF'],
                __('cp_due_title') => [$clients->sum('due'), 'CDF'],
                __('cp_total') => [$clients->sum('total'), 'CDF'],
                __('cp_tab_late') => $clients->where('late_days', '>', 0)->count(),
            ], 'errors' => new \Illuminate\Support\ViewErrorBag])
            <section class="sd-box">
                <h2>{{ __('cp_owing') }}</h2>
                @if ($zones->count() > 1)
                    @include('admin.loans.partials.tabs', ['action' => 'collector.payments.collect', 'param' => 'zone_id', 'current' => $zone?->id ?? 'all', 'tabsLabel' => __('zone'), 'keep' => [],
                        'tabs' => ['all' => [__('cp_all_zones'), $zoneCounts->sum()]] + $zones->mapWithKeys(fn ($one) => [$one->id => [$one->name, $zoneCounts[$one->id] ?? 0]])->all()])
                @endif
                @if ($clients->isEmpty())
                    @include('admin.loans.partials.empty', ['action' => 'collector.payments.collect', 'icon' => 'fa-circle-check', 'title' => __('cp_owing_none'), 'text' => __('cp_owing_none_text'), 'filtered' => false])
                @else
                    <table class="la-table">
                        <thead><tr><th>{{ __('ad_member') }}</th><th class="num">{{ __('cp_due_now') }}</th><th class="num">{{ __('pc_paid') }}</th><th class="num">{{ __('pc_balance') }}</th><th class="num">{{ __('cp_penalties') }}</th><th class="num">{{ __('cp_total') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                        <tbody>
                            @foreach ($clients as $client)
                                <tr>
                                    <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('collector.members.show', $client->member) }}">{{ $client->member->name }}</a><span class="la-sub">{{ $client->member->membership_number }} · {{ $client->member->zone?->name }}</span>@include('collector.partials.tel', ['person' => $client->member])</div></td>
                                    <td data-label="{{ __('cp_due_now') }}" class="num"><div>@if ($client->due > 0)<strong class="money">{{ format_amount($client->due) }}</strong>@if ($client->late_days)<br><span class="ul-late">{{ __('lo_late_since', ['count' => $client->late_days]) }}</span>@include('partials.past-end', ['days' => $client->past_days])@endif @else<span class="la-sub">{{ __('cp_next', ['date' => $client->next?->format('d/m/Y')]) }}</span>@endif</div></td>
                                    <td data-label="{{ __('pc_paid') }}" class="num"><span class="money">{{ format_amount($client->paid) }}</span></td>
                                    <td data-label="{{ __('pc_balance') }}" class="num"><span class="money">{{ format_amount($client->remaining) }}</span></td>
                                    <td data-label="{{ __('cp_penalties') }}" class="num"><span @class(['money', 'la-warn' => $client->penalties > 0])>{{ format_amount($client->penalties) }}</span></td>
                                    <td data-label="{{ __('cp_total') }}" class="num"><strong class="money">{{ format_amount($client->total) }}</strong></td>
                                    <td><div class="la-acts"><a class="sd-btn light" href="{{ route('collector.payments.collect', ['user_id' => $client->member->id]) }}" aria-label="{{ __('pc_collect') }} {{ $client->member->name }}">{{ __('pc_collect') }}</a></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/card-scanner.js') }}?v={{ filemtime(public_path('js/card-scanner.js')) }}"></script>
@includeWhen($loans->isNotEmpty(), 'partials.payment-form-script')
@endpush
