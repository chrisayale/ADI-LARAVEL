@extends('layouts.app')

@section('title', __('receipt') . ' - ' . $transaction->receipt_number)

@include('partials.dashboard-styles')
@include('receipts.styles')

@php
    $money = fn ($amount) => format_amount($amount) . ' ' . ($transaction->sacco?->primary_currency ?? 'CDF');
    // Money that the SACCO hands over, not money received
    $given = $transaction->payment_type === 'loan_disbursement';
    // Saved with the payment; receipts older than this have none
    $details = $transaction->details;
    $card = $transaction->payment_type === 'card_fee' ? $transaction->memberCard : null;
    $booklet = $transaction->payment_type === 'booklet_fee' ? $transaction->booklet : null;
    $installment = $transaction->loanRepayment;
    // The penalty has its own line below
    $notes = $details ? trim(str_replace(__('penalty_part_of_payment', ['amount' => number_format($details['penalty'], 2)]), '', (string) $transaction->notes)) : $transaction->notes;
@endphp

@section('content')
<div class="sd">
    <div class="rcp-bar">
        <button type="button" class="sd-btn" onclick="window.print()">{{ __('print_receipt') }}</button>
        <a class="sd-btn light" href="{{ $back }}">{{ __($card ? 'mk_back_card' : ($booklet ? 'bkt_back' : 'rp_collect_again')) }}</a>
    </div>

    <article class="rcp">
        <header>@include('partials.receipt-sacco', ['record' => $transaction])</header>

        <p class="rcp-paid"><span>{{ __($given ? 'rc_given' : 'rp_received') }}</span><strong>{{ $money($transaction->amount) }}</strong></p>

        @if ($transaction->status === 'reversed')<p class="rcp-notes" style="margin: 0 0 16px; text-align: center; color: #b42318; font-weight: 700">{{ __('mk_receipt_cancelled') }}</p>@endif

        <dl>
            @foreach (array_filter([
                'receipt_number' => $transaction->receipt_number,
                'date' => $transaction->payment_date->format('d/m/Y') . ' ' . $transaction->created_at->format('H:i'),
                'member' => $transaction->user?->name,
                'membership_number' => $transaction->user?->membership_number,
                'mk_what' => $card ? __("mk_reason_{$card->reason}") : ($booklet ? __("bkt_reason_{$booklet->reason}") : null),
                'mk_validity' => $card ? __('mk_from_to', ['from' => $card->valid_from->format('d/m/Y'), 'to' => $card->expires_at->format('d/m/Y')]) : null,
                'rp_loan' => ($booklet ?? $installment)?->loanApplication?->application_number,
                'installment' => $details ? null : $installment?->installment_number,
                'payment_method' => __($transaction->payment_method),
                'reference_number' => $transaction->reference_number,
                ($given ? 'recorded_by' : 'collected_by') => $transaction->recorder?->name,
            ]) as $label => $value)
                <div><dt>{{ __($label) }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
        </dl>

        @if ($details)
            <section>
                <h3>{{ __('rp_covers') }}</h3>
                <dl>
                    @foreach ($details['installments'] as $covered)
                        <div><dt>{{ __('rp_installment', ['number' => $covered['number'], 'date' => \Carbon\Carbon::parse($covered['due_date'])->format('d/m/Y')]) }}<small>{{ __($covered['settled'] ? 'rp_settled' : 'rp_partial') }}</small></dt><dd class="num">{{ $money($covered['amount']) }}</dd></div>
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

        @include('receipts.signatures', ['record' => $transaction])
        <footer>@if (! $given){{ __('thank_you_for_payment') }}. @endif{{ __('keep_this_receipt') }}.</footer>
    </article>
</div>
@endsection
