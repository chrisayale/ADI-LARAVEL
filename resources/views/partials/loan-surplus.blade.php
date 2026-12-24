@php
    $surplus = \App\Services\LoanSurplusService::collected($loan);
    $unpaidPenalties = \App\Services\LoanSurplusService::unpaidPenalties($loan);
    $money = fn ($value) => number_format($value, 2, ',', ' ') . ' CDF';
@endphp
@if($surplus > 0)
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">{{ __('surplus_settlement') }}</h6>
    </div>
    <div class="card-body">
        <p class="mb-2">{{ __('surplus_collected') }} : <strong>{{ $money($surplus) }}</strong></p>

        @if($loan->surplus_settled_at)
            <ul class="mb-0">
                @if($loan->surplus_to_penalties > 0)
                    <li>{{ __('surplus_used_for_penalties') }} : {{ $money($loan->surplus_to_penalties) }}</li>
                @endif
                @if($loan->surplus_to_savings > 0)
                    <li>{{ __('surplus_moved_to_savings') }} : {{ $money($loan->surplus_to_savings) }}</li>
                @endif
                @if($loan->surplus_refunded > 0)
                    <li>{{ __('surplus_refunded_to_member') }} : {{ $money($loan->surplus_refunded) }}</li>
                @endif
                <li>{{ __('surplus_settled_on') }} {{ $loan->surplus_settled_at->format('d/m/Y H:i') }}</li>
            </ul>
        @elseif(\App\Services\LoanSurplusService::canSettle($loan) && auth()->user()->hasRole('admin'))
            <form method="POST" action="{{ route('admin.loans.settle-surplus', $loan) }}">
                @csrf
                @if($unpaidPenalties > 0)
                    <div class="form-check mb-3">
                        <input type="hidden" name="pay_penalties" value="0">
                        <input class="form-check-input" type="checkbox" name="pay_penalties" id="pay_penalties" value="1" checked>
                        <label class="form-check-label" for="pay_penalties">
                            {{ __('surplus_pay_penalties_first') }} ({{ $money($unpaidPenalties) }})
                        </label>
                    </div>
                @endif
                <label class="form-label" for="surplus_destination">{{ __('surplus_destination') }}</label>
                <select class="form-select mb-3" name="destination" id="surplus_destination" required style="min-height: 44px;">
                    <option value="">—</option>
                    <option value="refund">{{ __('surplus_refund') }}</option>
                    <option value="savings">{{ __('surplus_to_savings_option') }}</option>
                </select>
                <button type="submit" class="btn btn-primary" onclick="return confirm(@js(__('surplus_confirm')))">
                    {{ __('surplus_settle') }}
                </button>
            </form>
        @else
            <p class="text-muted mb-0">{{ __('surplus_settled_at_end') }}</p>
        @endif
    </div>
</div>
@endif
