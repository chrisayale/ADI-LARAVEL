{{-- One installment to tick; $repayment, $loan, $ticked --}}
<li @class(['late' => $repayment->is_overdue])>
    <label>
        <input type="checkbox" class="repayment-checkbox loan-{{ $loan->id }}" name="repayment_ids[]" form="payment-form" value="{{ $repayment->id }}" data-amount="{{ $repayment->collectable_amount }}" data-loan="{{ $loan->id }}" @checked(in_array($repayment->id, $ticked))>
        <span><strong>{{ $repayment->due_date->format('d/m/Y') }}</strong><small>{{ __('ph_number', ['number' => $repayment->installment_number]) }}</small>
            @if ($repayment->status === 'paid')<b class="ul-late">{{ __('cp_only_penalty') }}</b>
            @elseif ($repayment->is_overdue)<b class="ul-late">{{ __('lo_late_since', ['count' => (int) round($repayment->due_date->copy()->startOfDay()->diffInDays(today()))]) }}</b>
            @elseif ($repayment->due_date->isToday())<small>{{ __('pc_is_today') }}</small>@endif
        </span>
        <span class="cp-money"><strong class="money">{{ format_amount($repayment->collectable_amount) }} CDF</strong>
            @if ($repayment->unpaid_penalty > 0 && $repayment->status !== 'paid')<small class="la-warn">{{ __('cp_line_penalty', ['amount' => format_amount($repayment->unpaid_penalty)]) }}</small>@endif
            @if ($repayment->total_paid > 0)<small>{{ __('cp_line_paid', ['amount' => format_amount($repayment->total_paid)]) }}</small>@endif
        </span>
    </label>
    @if ($repayment->notes)<p class="cp-note">{!! nl2br(e($repayment->notes)) !!}</p>@endif
    @if ($repayment->charged_penalty > 0)
        <details>
            <summary>{{ __('cp_note') }}</summary>
            <form method="POST" action="{{ route('collector.payments.penalty-note', $repayment) }}">
                @csrf
                <textarea class="fm-input" name="penalty_note" rows="2" maxlength="500" required aria-label="{{ __('cp_note') }}"></textarea>
                <p class="fm-help">{{ __('cp_note_help') }}</p>
                <button type="submit" class="sd-btn light">{{ __('cp_note_save') }}</button>
            </form>
        </details>
    @endif
</li>
