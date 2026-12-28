{{-- Repaid, left and penalties of $loan; $owed: CountsDebt --}}
@php $part = $owed['paid'] + $owed['remaining'] > 0 ? (int) floor($owed['paid'] / ($owed['paid'] + $owed['remaining']) * 100) : 0; @endphp
<div class="mb-bar" style="--part: {{ $part }}%" role="img" aria-label="{{ __('ls_repaid_part', ['part' => $part]) }}"></div>
<p class="mb-muted">{{ __('ls_repaid_part', ['part' => $part]) }} · {{ __('ls_paid_of', ['paid' => $loan->repayments->where('status', 'paid')->count(), 'total' => $loan->repayments->count()]) }}</p>
<dl class="mb-nums">
    @foreach (['mb_received' => $loan->amount_approved, 'la_repaid' => $owed['paid'], 'la_left' => $owed['remaining'], 'penalties' => $owed['penalties']] as $label => $amount)
        <div><dt>{{ __($label) }}</dt><dd @class(['money', 'la-warn' => $label === 'penalties' && $amount > 0])>{{ format_amount($amount) }} CDF</dd></div>
    @endforeach
</dl>
