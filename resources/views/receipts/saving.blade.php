@extends('layouts.app')

@section('title', __('receipt') . ' - ' . $saving->receipt_number)

@include('partials.dashboard-styles')
@include('receipts.styles')

@php
    $money = fn ($amount) => format_amount($amount) . ' ' . ($saving->sacco?->primary_currency ?? 'CDF');
    $deposit = $saving->transaction_type === 'deposit';
@endphp

@section('content')
<div class="sd">
    <div class="rcp-bar">
        <button type="button" class="sd-btn" onclick="window.print()">{{ __('print_receipt') }}</button>
        <a class="sd-btn light" href="{{ $back }}">{{ __('rc_saving_again') }}</a>
    </div>

    <article class="rcp">
        <header>@include('partials.receipt-sacco', ['record' => $saving])</header>

        <p class="rcp-paid"><span>{{ __($deposit ? 'rc_deposit' : 'rc_withdrawal') }}</span><strong>{{ $money($saving->amount) }}</strong></p>

        <dl>
            @foreach (array_filter([
                'receipt_number' => $saving->receipt_number,
                'transaction_number' => $saving->transaction_number,
                'date' => $saving->transaction_date->format('d/m/Y') . ' ' . $saving->created_at->format('H:i'),
                'member' => $saving->user?->name,
                'membership_number' => $saving->user?->membership_number,
                'recorded_by' => $saving->recorder?->name,
            ]) as $label => $value)
                <div><dt>{{ __($label) }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
            <div class="sum"><dt>{{ __('balance_after') }}</dt><dd class="num">{{ $money($saving->balance_after) }}</dd></div>
        </dl>

        @if ($saving->notes)<p class="rcp-notes">{{ $saving->notes }}</p>@endif

        @include('receipts.signatures', ['record' => $saving])
        <footer>{{ __('thank_you_for_banking') }}. {{ __('keep_this_receipt') }}.</footer>
    </article>
</div>
@endsection
