{{-- What comes next for $loan, in plain words; $owed: what is left to pay (CountsDebt), once the money is given --}}
@php $next = isset($owed) ? $loan->repayments->first(fn ($repayment) => $repayment->collectable_amount > 0) : null; @endphp
@if ($loan->incomplete){{ __('mb_say_incomplete') }}
@elseif (in_array($loan->status, ['pending', 'under_verification', 'verified'], true)){{ __('mb_say_' . $loan->status) }}
@elseif ($loan->status === 'approved'){{ __('mb_say_approved', ['amount' => format_amount($loan->amount_approved)]) }}
@elseif ($loan->status === 'rejected'){{ __('mb_say_rejected') }}@if ($loan->rejection_reason) {{ __('mb_reason', ['reason' => $loan->rejection_reason]) }}@endif
@elseif ($next && $owed['late_days'] > 0){{ trans_choice('mb_say_late', $owed['late_days'], ['count' => $owed['late_days'], 'amount' => format_amount($owed['due'])]) }}
@elseif ($next && $loan->status === 'completed'){{ __('mb_say_penalties', ['amount' => format_amount($owed['penalties'])]) }}
@elseif ($next && $next->due_date->isToday()){{ __('mb_say_today', ['amount' => format_amount($owed['due'])]) }}
@elseif ($next){{ __('mb_say_next', ['amount' => format_amount($next->collectable_amount), 'date' => $next->due_date->format('d/m/Y')]) }}
@elseif (isset($owed) && $loan->repayments->isNotEmpty()){{ __('mb_say_done') }}
@else{{ __('mb_say_granted') }}@endif
