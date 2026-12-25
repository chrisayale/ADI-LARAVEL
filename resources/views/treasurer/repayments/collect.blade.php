{{-- resources/views/treasurer/repayments/collect.blade.php --}}
@extends('layouts.app')

@section('title', __('msg_collect_loan_repayment'))

@section('content')
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('msg_collect_loan_repayment') }}</h1>
        <div>
            <a href="{{ route('treasurer.repayments.index') }}" class="btn btn-info">
                <i class="fas fa-history"></i> {{ __('msg_payment_history') }}
            </a>
            <a href="{{ route('treasurer.loans.assigned') }}" class="btn btn-secondary">
                <i class="fas fa-tasks"></i> {{ __('msg_my_assigned_loans') }}
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <h5 class="alert-heading">{{ __('msg_validation_errors') }}</h5>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <!-- Member Search -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('msg_find_member') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('treasurer.repayments.collect') }}" class="row">
                <div class="col-md-10 mb-3">
                    <label for="search">{{ __('msg_search_by_membership_number_phone_number_or_name') }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ $search ?? '' }}" placeholder="{{ __('msg_enter_membership_number_phone_or_name') }}" autofocus>
                </div>
                <div class="col-md-2 mb-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-search"></i> {{ __('msg_search') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if(isset($member))
        <!-- Member Information -->
        <div class="alert alert-info">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-user"></i> {{ $member->name }}</h5>
                    <p class="mb-1"><strong>{{ __('msg_membership') }}</strong> {{ $member->membership_number }}</p>
                    <p class="mb-1"><strong>{{ __('msg_phone') }}</strong> {{ $member->phone_number }}</p>
                </div>
                <div class="col-md-6 text-md-right">
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshMemberSummary({{ $member->id }})">
                        <i class="fas fa-sync-alt"></i> {{ __('msg_refresh') }}
                    </button>
                </div>
            </div>
        </div>

        @if($loans->isEmpty())
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                {{ __('msg_no_active_loans_found_for_this_member_that_are_ass') }}
            </div>
        @else
            <!-- Active Loans -->
            @foreach($loans as $loan)
                <div class="card mb-3 border-{{ $loan->repayments->where('due_date', '<', today())->where('status', '!=', 'paid')->count() > 0 ? 'danger' : 'success' }}">
                    <div class="card-header bg-{{ $loan->repayments->where('due_date', '<', today())->where('status', '!=', 'paid')->count() > 0 ? 'danger' : 'success' }} text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-file-invoice"></i>
                                {{ __('msg_loan_no') }} {{ $loan->application_number }}
                            </h5>
                            <span class="badge bg-light text-dark">
                                {{ __('msg_balance') }} CDF {{ number_format($loan->repayments->sum('effective_amount_due') - $loan->repayments->sum('amount_paid'), 2) }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive"><table class="table table-sm">
                            <thead>
                                <tr>
                                    <th width="50">
                                        <input type="checkbox"
                                               class="select-all"
                                               data-loan="{{ $loan->id }}">
                                    </th>
                                    <th>{{ __('msg_installment') }}</th>
                                    <th>{{ __('msg_due_date') }}</th>
                                    <th>{{ __('msg_amount_due') }}</th>
                                    <th>{{ __('msg_adjusted_amount') }}</th>
                                    <th>{{ __('msg_amount_paid') }}</th>
                                    <th>{{ __('msg_penalty') }}</th>
                                    <th>{{ __('msg_balance_2') }}</th>
                                    <th>{{ __('msg_difference') }}</th>
                                    <th>{{ __('msg_status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->repayments as $repayment)
                                    @php
                                        $repayment->setRelation('loanApplication', $loan);
                                        $effectiveDue = $repayment->effective_amount_due;
                                        $balance = $effectiveDue - $repayment->amount_paid;
                                        $isOverdue = $repayment->due_date < today() && $repayment->status != 'paid';
                                        $difference = $repayment->difference_amount;
                                        $differenceClass = $repayment->difference_type === 'surplus' ? 'text-success' : ($repayment->difference_type === 'shortfall' ? 'text-danger' : '');
                                    @endphp
                                    @if($balance > 0)
                                    <tr class="{{ $isOverdue ? 'table-danger' : '' }}">
                                        <td>
                                            <input type="checkbox"
                                                   class="repayment-checkbox loan-{{ $loan->id }}"
                                                   value="{{ $repayment->id }}"
                                                   data-amount="{{ $balance }}"
                                                   data-theoretical="{{ $effectiveDue }}"
                                                   data-adjusted="{{ $repayment->adjusted_amount ?? $repayment->amount_due }}"
                                                   data-paid="{{ $repayment->amount_paid }}"
                                                   data-penalty="{{ $repayment->penalty_amount ?? 0 }}"
                                                   data-loan="{{ $loan->id }}">
                                        </td>
                                        <td>{{ $repayment->installment_number }}</td>
                                        <td>{{ $repayment->due_date->format('d/m/Y') }}</td>
                                        <td class="font-weight-bold">CDF {{ number_format($effectiveDue, 2) }}</td>
                                        <td>
                                            <input type="number"
                                                   class="form-control form-control-sm adjusted-amount-input"
                                                   data-repayment-id="{{ $repayment->id }}"
                                                   value="{{ number_format($repayment->adjusted_amount ?? $repayment->amount_due, 2, '.', '') }}"
                                                   step="0.01"
                                                   min="{{ number_format($repayment->minimum_adjusted_amount, 2, '.', '') }}"
                                                   style="width: 100px;">
                                        </td>
                                        <td>CDF {{ number_format($repayment->amount_paid, 2) }}</td>
                                        <td>
                                            @if($repayment->penalty_amount > 0)
                                                <span class="text-danger font-weight-bold">CDF {{ number_format($repayment->penalty_amount, 2) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="font-weight-bold">CDF {{ number_format($balance, 2) }}</td>
                                        <td class="{{ $differenceClass }} font-weight-bold">
                                            @if($repayment->has_adjustment)
                                                @if($repayment->difference_type === 'surplus')
                                                    <i class="fas fa-arrow-up"></i> CDF {{ number_format($difference, 2) }}
                                                @elseif($repayment->difference_type === 'shortfall')
                                                    <i class="fas fa-arrow-down"></i> CDF {{ number_format($difference, 2) }}
                                                @else
                                                    -
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            @if($repayment->status == 'paid')
                                                <span class="badge bg-success">{{ __('msg_paid') }}</span>
                                            @elseif($repayment->status == 'partial')
                                                <span class="badge bg-warning">{{ __('msg_partial') }}</span>
                                            @elseif($isOverdue)
                                                <span class="badge bg-danger">{{ __('msg_overdue') }}</span>
                                            @else
                                                <span class="badge bg-secondary">{{ __('msg_pending') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table></div>
                    </div>
                </div>
            @endforeach

            <!-- Cumulative Surplus Display -->
            @php
                $totalSurplus = 0;
                if (isset($loan)) {
                    $totalSurplus = $loan->repayments->sum('difference_amount');
                }
            @endphp
            @if($totalSurplus > 0)
                <div class="alert alert-info mt-3">
                    <h6><i class="fas fa-info-circle"></i> {{ __('msg_cumulative_surplus') }}
                        <span class="text-success font-weight-bold">CDF {{ number_format($totalSurplus, 2) }}</span>
                    </h6>
                    <small class="text-muted">{{ __('msg_the_surplus_will_be_refunded_or_transferred_to_sav') }}</small>
                </div>
            @endif

            <!-- Payment Form -->
            <div class="card mt-4 border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-money-bill-wave"></i> {{ __('msg_process_payment') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('treasurer.repayments.process') }}" id="paymentForm">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $member->id }}">
                        <input type="hidden" name="loan_id" id="selected_loan_id" value="">
                        <div id="selectedRepayments"></div>

                        <div class="row mb-3">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>{{ __('msg_selected_installments') }}</label>
                                    <div class="form-control bg-light font-weight-bold" id="selectedCount">0</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>{{ __('msg_total_due_adjusted') }}</label>
                                    <div class="form-control bg-light font-weight-bold text-primary" id="totalTheoreticalAmount">0.00</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>{{ __('msg_total_adjusted_due') }}</label>
                                    <div class="form-control bg-light font-weight-bold" id="totalAdjustedAmount">0.00</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>{{ __('msg_total_penalties') }}</label>
                                    <div class="form-control bg-light font-weight-bold text-danger" id="totalPenaltyAmount">0.00</div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>{{ __('msg_total_difference') }}</label>
                                    <div class="form-control bg-light font-weight-bold text-info" id="totalDifferenceAmount">0.00</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="amount">{{ __('msg_payment_amount') }}</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">CDF</span>
                                        </div>
                                        <input type="number"
                                               name="amount"
                                               id="amount"
                                               class="form-control form-control-lg"
                                               required
                                               step="0.01"
                                               min="0.01">
                                    </div>
                                    @include('partials.overpayment-hint')
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="penalty_amount">{{ __('msg_penalty_amount') }}</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">CDF</span>
                                        </div>
                                        <input type="number"
                                               name="penalty_amount"
                                               id="penalty_amount"
                                               class="form-control form-control-lg"
                                               step="0.01"
                                               min="0"
                                               value="0">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="payment_method">{{ __('msg_payment_method') }}</label>
                                    <select name="payment_method" id="payment_method" class="form-control form-control-lg" required>
                                        <option value="">{{ __('msg_select_method') }}</option>
                                        <option value="cash">{{ __('msg_cash') }}</option>
                                        <option value="bank_transfer">{{ __('msg_bank_transfer') }}</option>
                                        <option value="mobile_money">{{ __('msg_mobile_money') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="reference_number">{{ __('msg_reference_number_optional') }}</label>
                                    <input type="text"
                                           name="reference_number"
                                           id="reference_number"
                                           class="form-control"
                                           placeholder="{{ __('msg_e_g_transaction_id_cheque_number') }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="notes">{{ __('msg_notes_optional') }}</label>
                                    <input type="text"
                                           name="notes"
                                           id="notes"
                                           class="form-control"
                                           placeholder="{{ __('msg_any_additional_notes') }}">
                                </div>
                            </div>
                        </div>

                        <div class="row mt-3">
                            <div class="col-12">
                                <button type="submit" class="btn btn-success btn-lg btn-block" id="submitBtn" disabled>
                                    <i class="fas fa-check-circle"></i> {{ __('msg_process_payment') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @elseif($search)
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-circle"></i>
            {{ __('msg_no_member_found_for_search_please_try_again', ['search' => $search]) }}
        </div>
    @else
        <div class="text-center py-5">
            <i class="fas fa-hand-holding-usd fa-4x text-muted mb-3"></i>
            <h4>{{ __('msg_search_for_a_member_to_collect_payment') }}</h4>
            <p class="text-muted">{{ __('msg_enter_membership_number_phone_number_or_name_above') }}</p>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let selectedRepayments = new Map();
    let selectedLoanId = null;

    // Handle adjusted amount input changes
    $(document).on('change', '.adjusted-amount-input', function() {
        const repaymentId = String($(this).data('repayment-id'));
        const checkbox = $(this).closest('tr').find('input.repayment-checkbox');
        const currentEffectiveDue = parseFloat(checkbox.data('theoretical'));
        const paid = parseFloat(checkbox.data('paid')) || 0;
        const minimum = parseFloat($(this).attr('min'));
        let adjustedAmount = parseFloat($(this).val()) || 0;

        // The server refuses it too: a treasurer cannot reduce an installment
        if (adjustedAmount !== currentEffectiveDue && (adjustedAmount < minimum || adjustedAmount <= paid)) {
            alert(@json(__('installment_minimum_hint')).replace(':minimum', Math.max(minimum, paid).toFixed(2)));
            adjustedAmount = currentEffectiveDue;
            $(this).val(adjustedAmount.toFixed(2));
        }

        // Update the difference display (difference between new adjusted and current effective due)
        const difference = adjustedAmount - currentEffectiveDue;
        const diffCell = $(this).closest('tr').find('td:nth-child(9)');

        if (difference > 0) {
            diffCell.html('<i class="fas fa-arrow-up text-success"></i> CDF ' + difference.toFixed(2));
            diffCell.removeClass('text-danger').addClass('text-success');
        } else if (difference < 0) {
            diffCell.html('<i class="fas fa-arrow-down text-danger"></i> CDF ' + Math.abs(difference).toFixed(2));
            diffCell.removeClass('text-success').addClass('text-danger');
        } else {
            diffCell.html('-');
            diffCell.removeClass('text-success text-danger');
        }

        // Balance left once the adjustment is applied. The current amount due stays in
        // data-theoretical, so that the form can tell which installments changed.
        const newBalance = parseFloat((adjustedAmount - paid).toFixed(2));
        checkbox.data('amount', newBalance);
        checkbox.data('adjusted', adjustedAmount);
        $(this).closest('tr').find('td:nth-child(8)').text('CDF ' + newBalance.toFixed(2));

        // Recalculate totals if this repayment is selected
        if (selectedRepayments.has(repaymentId)) {
            selectedRepayments.set(repaymentId, {
                ...selectedRepayments.get(repaymentId),
                amount: newBalance,
                adjustedAmount: adjustedAmount
            });
        }
        updateTotals();
    });

    // Handle checkbox changes
    $(document).on('change', '.repayment-checkbox', function() {
        const repaymentId = $(this).val();
        const amount = parseFloat($(this).data('amount'));
        const effectiveDue = parseFloat($(this).data('theoretical'));
        const penaltyAmount = parseFloat($(this).data('penalty') || 0);
        const loanId = $(this).data('loan');

        if ($(this).is(':checked')) {
            if (selectedRepayments.size > 0 && selectedLoanId && selectedLoanId !== loanId) {
                alert(@json(__('msg_choose_installments_from_one_loan_at_a_time')));
                $(this).prop('checked', false);
                return;
            }

            selectedRepayments.set(repaymentId, {
                id: repaymentId,
                amount: parseFloat(amount.toFixed(2)),
                theoreticalAmount: effectiveDue,
                adjustedAmount: parseFloat($(this).data('adjusted')),
                penaltyAmount: penaltyAmount,
                loanId: loanId
            });

            selectedLoanId = loanId;
            $('#selected_loan_id').val(loanId);
        } else {
            selectedRepayments.delete(repaymentId);

            if (selectedRepayments.size === 0) {
                selectedLoanId = null;
                $('#selected_loan_id').val('');
            }
        }

        updateSelectedInputs();
        updateTotals();
    });

    // Select all per loan
    $(document).on('change', '.select-all', function() {
        const loanId = $(this).data('loan');
        const isChecked = $(this).is(':checked');

        $(`.repayment-checkbox.loan-${loanId}`).each(function() {
            $(this).prop('checked', isChecked).trigger('change');
        });
    });

    // Update hidden inputs
    function updateSelectedInputs() {
        const container = $('#selectedRepayments');
        container.empty();

        selectedRepayments.forEach((value, key) => {
            container.append(`<input type="hidden" name="repayment_ids[]" value="${key}">`);
        });

        $('#selectedCount').text(selectedRepayments.size);
        $('#submitBtn').prop('disabled', selectedRepayments.size === 0);
        validateAmount();
    }

    // Update totals
    function updateTotals() {
        let totalTheoretical = 0;
        let totalAdjusted = 0;
        let totalPenalty = 0;
        let totalDifference = 0;

        selectedRepayments.forEach((value) => {
            totalTheoretical = parseFloat((totalTheoretical + value.theoreticalAmount).toFixed(2));
            totalAdjusted = parseFloat((totalAdjusted + value.amount).toFixed(2));
            totalPenalty = parseFloat((totalPenalty + (value.penaltyAmount || 0)).toFixed(2));
            totalDifference = parseFloat((totalDifference + (value.adjustedAmount - value.theoreticalAmount)).toFixed(2));
        });

        $('#totalTheoreticalAmount').text(totalTheoretical.toFixed(2));
        $('#totalAdjustedAmount').text(totalAdjusted.toFixed(2));
        $('#totalPenaltyAmount').text(totalPenalty.toFixed(2));
        $('#totalDifferenceAmount').text(totalDifference.toFixed(2));

        validateAmount();
    }

    // Validate payment amount
    function validateAmount() {
        let amount = parseFloat($('#amount').val()) || 0;
        let totalDue = parseFloat($('#totalAdjustedAmount').text()) || 0;

        amount = parseFloat(amount.toFixed(2));
        totalDue = parseFloat(totalDue.toFixed(2));

        // The excess over the selected installments is carried over to the next ones
        const balance = loanBalance(selectedLoanId ? [selectedLoanId] : []);
        $('#amount').attr('max', balance.toFixed(2));
        showOverpaymentHint(amount, totalDue, balance);

        if (amount > balance) {
            $('#amount').addClass('is-invalid');
            $('#submitBtn').prop('disabled', true);
            return false;
        } else if (amount <= 0) {
            $('#amount').addClass('is-invalid');
            $('#submitBtn').prop('disabled', true);
            return false;
        } else {
            $('#amount').removeClass('is-invalid');
            if (selectedRepayments.size > 0) {
                $('#submitBtn').prop('disabled', false);
            }
            return true;
        }
    }

    // Amount input handler
    $('#amount').on('input', function() {
        validateAmount();
    });

    // Form submission validation
    $('#paymentForm').submit(function(e) {
        if (selectedRepayments.size === 0) {
            e.preventDefault();
            alert(@json(__('msg_choose_at_least_one_installment_to_pay')));
            return false;
        }

        if (!selectedLoanId) {
            e.preventDefault();
            alert(@json(__('msg_choose_the_installments_of_a_loan_first')));
            return false;
        }

        const amount = parseFloat($('#amount').val()) || 0;
        if (amount <= 0) {
            e.preventDefault();
            alert(@json(__('msg_enter_a_valid_amount')));
            return false;
        }

        if (amount > loanBalance([selectedLoanId])) {
            e.preventDefault();
            alert(@json(__('msg_the_amount_cannot_exceed_the_remaining_balance_of')));
            return false;
        }

        // Add adjusted amounts to form data
        const adjustedAmounts = {};
        $('.adjusted-amount-input').each(function() {
            const repaymentId = $(this).data('repayment-id');
            const theoreticalAmount = parseFloat($(this).closest('tr').find('input.repayment-checkbox').data('theoretical'));
            const adjustedAmount = parseFloat($(this).val()) || 0;

            if (adjustedAmount > 0 && adjustedAmount != theoreticalAmount) {
                adjustedAmounts[repaymentId] = adjustedAmount;
            }
        });

        // Remove any existing adjusted_amounts inputs
        $('input[name^="adjusted_amounts"]').remove();

        // Add adjusted amounts as hidden inputs
        Object.keys(adjustedAmounts).forEach(function(key) {
            $('#paymentForm').append(`<input type="hidden" name="adjusted_amounts[${key}]" value="${adjustedAmounts[key]}">`);
        });

        // Add penalty amount to form data
        const penaltyAmount = parseFloat($('#penalty_amount').val()) || 0;
        $('input[name="penalty_amount"]').remove();
        if (penaltyAmount > 0) {
            $('#paymentForm').append(`<input type="hidden" name="penalty_amount" value="${penaltyAmount}">`);
        }

        return true;
    });

    window.refreshMemberSummary = function(memberId) {
        location.reload();
    };
});
</script>
@endpush