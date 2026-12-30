{{-- The rounding of the installments, given back at the end of the loan --}}
@php
    $surplus = \App\Services\LoanSurplusService::collected($loan);
    $unpaidPenalties = \App\Services\LoanSurplusService::unpaidPenalties($loan);
    $money = fn ($value) => format_amount($value) . ' CDF';
@endphp
@if ($surplus > 0)
<section class="sd-box">
    <h2>{{ __('surplus_settlement') }}</h2>
    @include('partials.details', ['facts' => [__('surplus_collected') => $money($surplus)] + ($loan->surplus_settled_at ? array_filter([
        __('surplus_used_for_penalties') => $loan->surplus_to_penalties > 0 ? $money($loan->surplus_to_penalties) : null,
        __('surplus_moved_to_savings') => $loan->surplus_to_savings > 0 ? $money($loan->surplus_to_savings) : null,
        __('surplus_refunded_to_member') => $loan->surplus_refunded > 0 ? $money($loan->surplus_refunded) : null,
        __('surplus_settled_on') => $loan->surplus_settled_at->format('d/m/Y H:i'),
    ]) : [])])
    @if ($loan->surplus_settled_at)
    @elseif (\App\Services\LoanSurplusService::canSettle($loan) && auth()->user()->hasRole('admin'))
        <form method="POST" action="{{ route('admin.loans.settle-surplus', $loan) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('surplus_confirm')) }})" style="margin-top: 18px; max-width: 460px">
            @csrf
            @if ($unpaidPenalties > 0)
                <input type="hidden" name="pay_penalties" value="0">
                <label class="fm-option" style="margin-bottom: 16px"><input type="checkbox" name="pay_penalties" value="1" checked>{{ __('surplus_pay_penalties_first') }} ({{ $money($unpaidPenalties) }})</label>
            @endif
            <label for="surplus_destination">{{ __('surplus_destination') }}</label>
            <select class="fm-input" name="destination" id="surplus_destination" required>
                <option value=""></option>
                <option value="refund">{{ __('surplus_refund') }}</option>
                @if (offers('savings'))<option value="savings">{{ __('surplus_to_savings_option') }}</option>@endif
            </select>
            <button type="submit" class="sd-btn" style="margin-top: 16px">{{ __('surplus_settle') }}</button>
        </form>
    @else<p class="dt-text">{{ __('surplus_settled_at_end') }}</p>@endif
</section>
@endif
