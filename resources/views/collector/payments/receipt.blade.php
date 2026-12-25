@extends('layouts.app')

@section('title', __('receipt') . ' - ' . $transaction->receipt_number)

@include('partials.dashboard-styles')

@php
    $currency = $transaction->sacco?->primary_currency ?? 'CDF';
    $money = fn ($amount) => number_format((float) $amount, 2) . ' ' . $currency;
    // Saved with the payment; receipts older than this have none
    $details = $transaction->details;
    $loan = $transaction->loanRepayment?->loanApplication;
    // The penalty has its own line below
    $notes = $details ? trim(str_replace(__('penalty_part_of_payment', ['amount' => number_format($details['penalty'], 2)]), '', (string) $transaction->notes)) : $transaction->notes;
@endphp

@push('styles')
<style>
    .rcp { max-width: 560px; margin: 0 auto 24px; padding: clamp(20px, 4vw, 36px); background: #fff; border: 1px solid var(--line); border-radius: 16px; }
    .rcp header { padding-bottom: 18px; border-bottom: 2px solid var(--green); text-align: center; }
    .rcp header h2 { font-size: 1.5rem; }
    .rcp header p { margin: 4px 0 0; color: var(--muted); }
    .rcp-paid { padding: 22px 0 18px; text-align: center; }
    .rcp-paid span { display: block; color: var(--muted); }
    .rcp-paid strong { font: 700 clamp(1.7rem, 6vw, 2.2rem) Montserrat, sans-serif; color: var(--green); }
    .rcp h3 { margin: 24px 0 6px; font-size: 1.05rem; font-weight: 700; }
    .rcp dl { margin: 0; }
    .rcp dl div { display: flex; justify-content: space-between; gap: 20px; padding: 9px 0; border-top: 1px solid var(--line); }
    .rcp dt { font-weight: 400; color: var(--muted); }
    .rcp dt small { display: block; }
    .rcp dd { margin: 0; text-align: right; font-weight: 500; overflow-wrap: anywhere; }
    .rcp .num { flex-shrink: 0; white-space: nowrap; padding: 0; font-variant-numeric: tabular-nums; }
    .rcp dl .sum { border-top: 2px solid #17231c; }
    .rcp dl .sum dt, .rcp dl .sum dd { color: #17231c; font-weight: 700; }
    .rcp-notes { margin: 20px 0 0; white-space: pre-line; overflow-wrap: anywhere; }
    .rcp-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-top: 64px; text-align: center; }
    .rcp-sign div { padding-top: 8px; border-top: 1px solid #17231c; }
    .rcp-sign span { display: block; color: var(--muted); font-size: .92rem; }
    .rcp footer { margin-top: 28px; text-align: center; color: var(--muted); font-size: .95rem; }
    .rcp-bar { max-width: 560px; margin: 0 auto 20px; display: flex; flex-wrap: wrap; gap: 12px; }
    .rcp-bar .sd-btn { flex: 1 0 auto; border: 1px solid var(--green); }
    @media print {
        @page { margin: 10mm; }
        body, .main-wrapper, .main-content { margin: 0 !important; padding: 0 !important; background: #fff !important; min-height: 0 !important; }
        .sidebar, .overlay, .header, .main-wrapper > footer, .toast-container, .toast, .alert, .rcp-bar { display: none !important; }
        .sd { padding: 0; }
        .rcp { max-width: 120mm; margin: 0 auto; padding: 0; border: 0; font-size: 10pt; line-height: 1.35; }
        .rcp dl div { padding: 5px 0; }
        .rcp h3 { margin-top: 14px; font-size: 11pt; }
        .rcp-paid { margin: 0; padding: 12px 0; }
        .rcp-paid strong { font-size: 18pt; }
        .rcp-sign { margin-top: 48px; }
        .rcp footer { margin-top: 14px; font-size: 9pt; }
        .rcp section, .rcp dl div, .rcp-sign { break-inside: avoid; }
    }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="rcp-bar">
        <button type="button" class="sd-btn" onclick="window.print()">{{ __('print_receipt') }}</button>
        <a class="sd-btn light" href="{{ route('collector.payments.collect') }}">{{ __('rp_collect_again') }}</a>
    </div>

    <article class="rcp">
        <header>@include('partials.receipt-sacco', ['record' => $transaction])</header>

        <p class="rcp-paid"><span>{{ __('rp_received') }}</span><strong>{{ $money($transaction->amount) }}</strong></p>

        <dl>
            @foreach (array_filter([
                'receipt_number' => $transaction->receipt_number,
                'date' => $transaction->payment_date->format('d/m/Y') . ' ' . $transaction->created_at->format('H:i'),
                'member' => $transaction->user?->name,
                'membership_number' => $transaction->user?->membership_number,
                'rp_loan' => $loan?->application_number,
                'payment_method' => __($transaction->payment_method),
                'reference_number' => $transaction->reference_number,
                'collected_by' => $transaction->recorder?->name,
            ]) as $label => $value)
                <div><dt>{{ __($label) }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>

        @if ($details)
            <section>
                <h3>{{ __('rp_covers') }}</h3>
                <dl>
                    @foreach ($details['installments'] as $installment)
                        <div><dt>{{ __('rp_installment', ['number' => $installment['number'], 'date' => \Carbon\Carbon::parse($installment['due_date'])->format('d/m/Y')]) }}<small>{{ __($installment['settled'] ? 'rp_settled' : 'rp_partial') }}</small></dt><dd class="num">{{ $money($installment['amount']) }}</dd></div>
                    @endforeach
                    @if ($details['penalty'] > 0)
                        <div><dt>{{ __('rp_penalty') }}</dt><dd class="num">{{ $money($details['penalty']) }}</dd></div>
                    @endif
                    <div class="sum"><dt>{{ __('total_paid') }}</dt><dd class="num">{{ $money($transaction->amount) }}</dd></div>
                </dl>
            </section>
            <section>
                <h3>{{ __('rp_left') }}</h3>
                @if ($details['left']['total'] > 0)
                    <dl>
                        <div><dt>{{ __('rp_left_loan') }}</dt><dd class="num">{{ $money($details['left']['remaining']) }}</dd></div>
                        @if ($details['left']['penalties'] > 0)
                            <div><dt>{{ __('rp_penalty') }}</dt><dd class="num">{{ $money($details['left']['penalties']) }}</dd></div>
                        @endif
                        <div class="sum"><dt>{{ __('rp_left_total') }}</dt><dd class="num">{{ $money($details['left']['total']) }}</dd></div>
                    </dl>
                @else
                    <p>{{ __('rp_nothing_left') }}</p>
                @endif
            </section>
        @endif

        @if ($notes)<p class="rcp-notes">{{ $notes }}</p>@endif

        <div class="rcp-sign">
            <div><span>{{ __('collector_signature') }}</span>{{ $transaction->recorder?->name }}</div>
            <div><span>{{ __('member_signature') }}</span>{{ $transaction->user?->name }}</div>
        </div>
        <footer>{{ __('thank_you_for_payment') }}. {{ __('keep_this_receipt') }}.</footer>
    </article>
</div>
@endsection

@push('scripts')
<script>
    // ?print=true opens the print window at once
    if (new URLSearchParams(location.search).get('print') === 'true') window.addEventListener('load', () => window.print());
</script>
@endpush
