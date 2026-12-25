{{-- Approve and reject windows of every request in $loans, with the live calculation --}}
@foreach($loans as $loan)
<div class="modal fade" id="approveModal{{ $loan->id }}" tabindex="-1" role="dialog" aria-labelledby="approveModalLabel{{ $loan->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.approve', $loan) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="approveModalLabel{{ $loan->id }}">
                        <i class="fas fa-check-circle"></i> {{ __('approve_loan_application') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        {{ __('application_number') }}: <strong>{{ $loan->application_number }}</strong><br>
                        {{ __('member') }}: <strong>{{ $loan->user->name }}</strong><br>
                        {{ __('amount_applied') }}: <strong>{{ number_format($loan->amount_applied, 2) }}</strong>
                    </div>

                    <!-- Approved Amount -->
                    <div class="form-group mb-3">
                        <label for="amount_approved{{ $loan->id }}" class="form-label">{{ __('approved_amount') }} *</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">CDF</span>
                            </div>
                            <input type="number"
                                   name="amount_approved"
                                   id="amount_approved{{ $loan->id }}"
                                   class="form-control"
                                   required
                                   step="0.01"
                                   min="1"
                                   max="{{ $loan->amount_applied }}"
                                   value="{{ $loan->amount_applied }}" style="min-height: 44px;">
                        </div>
                        <small class="text-muted">{{ __('maximum_amount') }}: {{ number_format($loan->amount_applied, 2) }}</small>
                    </div>

                    <!-- Interest Rate -->
                    <div class="form-group mb-3">
                        <label for="interest_rate{{ $loan->id }}" class="form-label">{{ __('interest_rate') }} (%) *</label>
                        <div class="input-group">
                            <input type="number"
                                   name="interest_rate"
                                   id="interest_rate{{ $loan->id }}"
                                   class="form-control"
                                   required
                                   step="any"
                                   min="0"
                                   max="100"
                                   value="{{ $loan->interest_rate ?? 12 }}" style="min-height: 44px;">
                            <div class="input-group-append">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <small class="text-muted" id="ratePeriodLabel{{ $loan->id }}">{{ __('per_annum') }}</small>
                    </div>

                    <!-- Duration & Frequency & Amortization Method -->
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="duration_value{{ $loan->id }}" class="form-label">
                                    {{ __('duration') }} ({{ $loan->repayment_frequency == 'daily' ? __('days') : ($loan->repayment_frequency == 'weekly' ? __('weeks') : __('months')) }})
                                </label>
                                <input type="number"
                                       name="duration_value"
                                       id="duration_value{{ $loan->id }}"
                                       class="form-control"
                                   required
                                   min="1"
                                   max="365"
                                   value="{{ $loan->duration_value ?? ($loan->duration_months ?? 12) }}" style="min-height: 44px;">
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="repayment_frequency{{ $loan->id }}" class="form-label">{{ __('repayment_frequency') }} *</label>
                                <select name="repayment_frequency"
                                        id="repayment_frequency{{ $loan->id }}"
                                        class="form-select"
                                        required
                                        data-days="{{ __('days') }}"
                                        data-weeks="{{ __('weeks') }}"
                                        data-months="{{ __('months') }}"
                                        data-per30days="{{ __('per_30_days') }}"
                                        data-perannum="{{ __('per_annum') }}"
                                        data-duration="{{ __('duration') }}" style="min-height: 44px;">
                                    <option value="daily" {{ ($loan->repayment_frequency ?? 'daily') == 'daily' ? 'selected' : '' }}>{{ __('daily') }}</option>
                                    <option value="weekly" {{ ($loan->repayment_frequency ?? 'daily') == 'weekly' ? 'selected' : '' }}>{{ __('weekly') }}</option>
                                    <option value="monthly" {{ ($loan->repayment_frequency ?? 'daily') == 'monthly' ? 'selected' : '' }}>{{ __('monthly') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="amortization_method{{ $loan->id }}" class="form-label">{{ __('amortization_method') }} *</label>
                                <select name="amortization_method"
                                        id="amortization_method{{ $loan->id }}"
                                        class="form-select"
                                        required
                                        data-pato-ndogo="{{ __('pato_ndogo_method') }}"
                                        data-french="{{ __('french_method') }}"
                                        data-flat-rate="{{ __('flat_rate_method') }}"
                                        data-constant-capital="{{ __('constant_capital_method') }}" style="min-height: 44px;">
                                    <option value="pato_ndogo" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'pato_ndogo' ? 'selected' : '' }}>{{ __('pato_ndogo_method') }}</option>
                                    <option value="french" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'french' ? 'selected' : '' }}>{{ __('french_method') }}</option>
                                    <option value="flat_rate" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'flat_rate' ? 'selected' : '' }}>{{ __('flat_rate_method') }}</option>
                                    <option value="constant_capital" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'constant_capital' ? 'selected' : '' }}>{{ __('constant_capital_method') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Adjusted Amount (Pato Ndogo Daily) -->
                    <div class="form-group mb-3" id="adjustedAmountRow{{ $loan->id }}" style="display: none;">
                        <label for="adjusted_daily_amount{{ $loan->id }}" class="form-label">{{ __('adjusted_periodic_amount') }} <span class="text-info">*</span></label>
                        <input type="number"
                               name="adjusted_daily_amount"
                               id="adjusted_daily_amount{{ $loan->id }}"
                               class="form-control"
                               step="0.01"
                               min="1"
                               value="{{ $loan->adjusted_daily_amount ?? '' }}"
                               placeholder="{{ __('enter_adjusted_amount_placeholder') }}" style="min-height: 44px;">
                        <small class="text-muted">{{ __('adjust_periodic_amount_hint') }}</small>
                        <!-- Hidden fields for form submission -->
                        <input type="hidden" id="theoretical_daily_amount{{ $loan->id }}" name="theoretical_daily_amount" value="{{ $loan->theoretical_daily_amount ?? '' }}">
                        <input type="hidden" id="total_surplus_amount{{ $loan->id }}" name="total_surplus_amount" value="{{ $loan->total_surplus_amount ?? '' }}">
                        <input type="hidden" id="surplus_type{{ $loan->id }}" name="surplus_type" value="{{ $loan->surplus_type ?? '' }}">
                    </div>

                    <!-- Late Penalty Settings -->
                    <div class="form-group mb-3" id="latePenaltyRow{{ $loan->id }}" style="display: none;">
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-dark py-2">
                                <h6 class="m-0 font-weight-bold"><i class="fas fa-exclamation-triangle"></i> {{ __('late_penalty_settings') }}</h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="apply_late_penalty{{ $loan->id }}" name="apply_late_penalty" value="1" {{ old('apply_late_penalty', $loan->apply_late_penalty) ? 'checked' : '' }} style="min-height: 20px; min-width: 20px;">
                                            <label class="form-check-label" for="apply_late_penalty{{ $loan->id }}">
                                                <strong>{{ __('apply_late_penalty') }}</strong>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="late_penalty_amount{{ $loan->id }}" class="form-label">{{ __('late_penalty_amount') }} (CDF)</label>
                                            <input type="number" step="1" class="form-control" id="late_penalty_amount{{ $loan->id }}" name="late_penalty_amount" value="{{ $loan->late_penalty_amount ?? 2000 }}" min="0" style="min-height: 44px;">
                                            <small class="text-muted">{{ __('late_penalty_hint') }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="approval_notes{{ $loan->id }}" class="form-label">{{ __('approval_notes') }}</label>
                        <textarea name="approval_notes"
                                  id="approval_notes{{ $loan->id }}"
                                  class="form-control"
                                  rows="3"
                                  placeholder="{{ __('approval_notes_placeholder') }}" style="min-height: 44px;"></textarea>
                    </div>

                    <!-- Calculated Summary -->
                    <div class="card bg-light mt-3">
                        <div class="card-body">
                            <h6>{{ __('loan_summary_calculated') }}</h6>
                            <div class="row g-2">
                                <div class="col-6">
                                    <span id="durationLabel{{ $loan->id }}">{{ __('duration') }}:</span>
                                </div>
                                <div class="col-6 text-end">
                                    <strong id="durationDisplay{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">
                                    <span id="paymentLabel{{ $loan->id }}">{{ __('periodic_payment') }}:</span>
                                </div>
                                <div class="col-6 text-end">
                                    <strong id="periodicPaymentDisplay{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('total_interest') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="interest{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('total_repayable') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="total{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('interest_rate_label') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="rateDisplay{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('amortization_method_label') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="methodDisplay{{ $loan->id }}">-</strong>
                                </div>
                            </div>

                            <!-- Adjusted Amount & Gap (Pato Ndogo Daily) -->
                            <div class="row g-2 mt-2" id="adjustedSummaryRow{{ $loan->id }}" style="display: none;">
                                <div class="col-12">
                                    <hr class="my-2">
                                    <div class="row g-2">
                                        <div class="col-6">{{ __('adjusted_periodic_amount') }}:</div>
                                        <div class="col-6 text-end">
                                            <strong id="adjustedDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                        <div class="col-6">{{ __('theoretical_periodic_amount') }}:</div>
                                        <div class="col-6 text-end">
                                            <strong id="theoreticalDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                        <div class="col-6">
                                            <span class="text-muted" id="gapLabel{{ $loan->id }}">{{ __('gap') }}:</span>
                                        </div>
                                        <div class="col-6 text-end">
                                            <strong class="text-info" id="gapDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                        <div class="col-6">{{ __('total_gap_amount') }}:</div>
                                        <div class="col-6 text-end">
                                            <strong class="text-info" id="totalGapDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">
                        <i class="fas fa-times"></i> {{ __('cancel') }}
                    </button>
                    <button type="submit" class="btn btn-success" style="min-height: 44px;">
                        <i class="fas fa-check-circle"></i> {{ __('approve_loan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal{{ $loan->id }}" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel{{ $loan->id }}" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.reject', $loan) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="rejectModalLabel{{ $loan->id }}">
                        <i class="fas fa-times-circle"></i> {{ __('reject_loan_application') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        {{ __('reject_action_warning') }}
                    </div>

                    <div class="form-group mb-3">
                        <label for="rejection_reason{{ $loan->id }}" class="form-label">{{ __('rejection_reason') }} *</label>
                        <textarea name="rejection_reason"
                                  id="rejection_reason{{ $loan->id }}"
                                  class="form-control"
                                  rows="4"
                                  required
                                  placeholder="{{ __('rejection_reason_placeholder') }}" style="min-height: 44px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">
                        <i class="fas fa-times"></i> {{ __('cancel') }}
                    </button>
                    <button type="submit" class="btn btn-danger" style="min-height: 44px;">
                        <i class="fas fa-times-circle"></i> {{ __('reject_loan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@push('scripts')
<script>
// Auto-calculate loan summary for each modal
@foreach($loans as $loan)
(function(loanId, maxAmount) {
    // Get translation strings from data attributes
    const translations = {
        days: $('#repayment_frequency' + loanId).data('days'),
        weeks: $('#repayment_frequency' + loanId).data('weeks'),
        months: $('#repayment_frequency' + loanId).data('months'),
        per30days: $('#repayment_frequency' + loanId).data('per30days'),
        perAnnum: $('#repayment_frequency' + loanId).data('perannum'),
        duration: $('#repayment_frequency' + loanId).data('duration'),
        patoNdogoMethod: $('#amortization_method' + loanId).data('pato-ndogo'),
        frenchMethod: $('#amortization_method' + loanId).data('french'),
        flatRateMethod: $('#amortization_method' + loanId).data('flat-rate'),
        constantCapitalMethod: $('#amortization_method' + loanId).data('constant-capital')
    };

    $('#amount_approved' + loanId + ', #interest_rate' + loanId + ', #duration_value' + loanId + ', #repayment_frequency' + loanId + ', #amortization_method' + loanId).on('input change', function() {
        calculateLoan(loanId);
    });

    // An adjusted amount only suits the amount and duration it was chosen for
    $('#amount_approved' + loanId + ', #duration_value' + loanId + ', #repayment_frequency' + loanId).on('input', function() {
        $('#adjusted_daily_amount' + loanId).val('');
        calculateLoan(loanId);
    });

    // Same rounding as LoanApplication::roundedDailyAmount
    function roundedDailyAmount(theoretical) {
        return Math.ceil(Number(theoretical.toFixed(2)) / 100) * 100;
    }

    // Amount typed by the admin or, when blank, the rounded theoretical amount
    function currentAdjustedAmount(theoretical) {
        const typed = parseFloat($('#adjusted_daily_amount' + loanId).val());
        return !isNaN(typed) && typed > 0 ? typed : roundedDailyAmount(theoretical);
    }

    // Handle adjusted amount change
    $('#adjusted_daily_amount' + loanId).on('input', function() {
        calculateLoan(loanId);
    });

    function calculateLoan(loanId) {
        let principal = parseFloat($('#amount_approved' + loanId).val()) || 0;
        let rate = parseFloat($('#interest_rate' + loanId).val()) || 0;
        let duration = parseInt($('#duration_value' + loanId).val()) || 1;
        let frequency = $('#repayment_frequency' + loanId).val() || 'monthly';
        let method = $('#amortization_method' + loanId).val() || 'pato_ndogo';

        // Pato Ndogo sets its own rate (10% per month of 30 days), above 100% for long loans
        const isPatoNdogo = method === 'pato_ndogo';
        $('#interest_rate' + loanId).prop('readonly', isPatoNdogo).prop('max', isPatoNdogo ? '' : 100);
        if (isPatoNdogo) {
            rate = duration * { daily: 1, weekly: 7, monthly: 30 }[frequency] / 30 * 10;
            $('#interest_rate' + loanId).val(rate.toFixed(2));
        }

        // Validate amount doesn't exceed max
        if (principal > maxAmount) {
            $('#amount_approved' + loanId).val(maxAmount);
            principal = maxAmount;
        }

        // Number formatting helper - French format with CDF
        function formatCDF(value) {
            if (isNaN(value)) return '-';
            return value.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' CDF';
        }

        // Update duration label and display
        const freqLabels = {
            'daily': translations.days,
            'weekly': translations.weeks,
            'monthly': translations.months
        };
        const paymentLabels = {
            'daily': '{{ __('daily_payment') }}',
            'weekly': '{{ __('weekly_payment') }}',
            'monthly': '{{ __('monthly_payment') }}'
        };
        $('#durationLabel' + loanId).text(translations.duration + ':');
        $('#durationDisplay' + loanId).text(duration + ' ' + freqLabels[frequency]);
        $('#paymentLabel' + loanId).text(paymentLabels[frequency] + ' :');

        // Update rate period label - show full rate description
        const ratePeriodLabels = {
            'daily': translations.per30days,
            'weekly': translations.per30days,
            'monthly': translations.perAnnum
        };
        $('#ratePeriodLabel' + loanId).text(ratePeriodLabels[frequency]);
        $('#rateDisplay' + loanId).text(rate + ' % ' + ratePeriodLabels[frequency].toLowerCase());

        // Update amortization method display
        const methodLabels = {
            'pato_ndogo': translations.patoNdogoMethod,
            'french': translations.frenchMethod,
            'flat_rate': translations.flatRateMethod,
            'constant_capital': translations.constantCapitalMethod
        };
        $('#methodDisplay' + loanId).text(methodLabels[method]);

        // Calculate based on method and frequency
        let totalInterest = 0;
        let totalRepayable = 0;
        let periodicPayment = 0;

        // Pato Ndogo daily exact theoretical calculation (matches PHP model)
        function calculatePatoNdogoTheoretical(principal, duration) {
            // Theoretical rate = (duration in days / 30) * 10%
            const daysPerPeriod = { daily: 1, weekly: 7, monthly: 30 }[frequency];
            const theoreticalRate = (duration * daysPerPeriod / 30) * 0.10;
            const theoreticalTotalInterest = principal * theoreticalRate;
            const theoreticalTotalRepayable = principal + theoreticalTotalInterest;
            const theoreticalPeriodicPayment = theoreticalTotalRepayable / duration;
            return {
                periodicPayment: theoreticalPeriodicPayment,
                totalInterest: theoreticalTotalInterest,
                totalRepayable: theoreticalTotalRepayable,
                theoreticalRate: theoreticalRate
            };
        }

        if (method === 'pato_ndogo' || (frequency === 'daily' && method === 'flat_rate')) {
            // For daily flat rate / pato_ndogo: rate is per 30 days
            if (method === 'pato_ndogo') {
                const adjustedAmount = currentAdjustedAmount(calculatePatoNdogoTheoretical(principal, duration).periodicPayment);

                // Use adjusted daily amount
                periodicPayment = adjustedAmount;
                totalRepayable = periodicPayment * duration;
                totalInterest = totalRepayable - principal;

                // Calculate EXACT theoretical amount (Pato Ndogo formula)
                const theoretical = calculatePatoNdogoTheoretical(principal, duration);
                const theoreticalDaily = theoretical.periodicPayment;
                $('#theoretical_daily_amount' + loanId).val(theoreticalDaily.toFixed(6));

                // Calculate surplus/shortfall
                const difference = adjustedAmount - theoreticalDaily;
                const totalSurplus = difference * duration;
                $('#total_surplus_amount' + loanId).val(Math.abs(totalSurplus).toFixed(2));
                $('#surplus_type' + loanId).val(difference >= 0 ? 'surplus' : 'shortfall');
            } else {
                // Auto-calculate with EXACT Pato Ndogo theoretical formula
                const theoretical = calculatePatoNdogoTheoretical(principal, duration);
                periodicPayment = theoretical.periodicPayment;
                totalInterest = theoretical.totalInterest;
                totalRepayable = theoretical.totalRepayable;

                $('#theoretical_daily_amount' + loanId).val(periodicPayment.toFixed(6));
                $('#total_surplus_amount' + loanId).val('0');
                $('#surplus_type' + loanId).val('none');
            }
        } else {
            // For weekly/monthly or French method
            let periodsPerYear = frequency === 'monthly' ? 12 : (frequency === 'weekly' ? 52 : 365);
            let ratePerPeriod = rate / 100 / (periodsPerYear / 12); // Convert to per period
            let totalPeriods = frequency === 'monthly' ? duration : (frequency === 'weekly' ? duration : duration);

            if (method === 'french') {
                // French method (amortizing)
                if (ratePerPeriod > 0) {
                    periodicPayment = principal * (ratePerPeriod * Math.pow(1 + ratePerPeriod, totalPeriods)) / (Math.pow(1 + ratePerPeriod, totalPeriods) - 1);
                } else {
                    periodicPayment = principal / totalPeriods;
                }
                totalRepayable = periodicPayment * totalPeriods;
                totalInterest = totalRepayable - principal;
            } else if (method === 'flat_rate') {
                // Flat rate
                totalInterest = principal * (rate / 100) * (totalPeriods / periodsPerYear);
                totalRepayable = principal + totalInterest;
                periodicPayment = totalRepayable / totalPeriods;
            } else if (method === 'constant_capital') {
                // Constant capital (decreasing payments)
                const capitalPerPeriod = principal / totalPeriods;
                // Average payment for display
                const firstPayment = capitalPerPeriod + principal * ratePerPeriod;
                const lastPayment = capitalPerPeriod + capitalPerPeriod * ratePerPeriod;
                periodicPayment = (firstPayment + lastPayment) / 2;
                totalRepayable = (firstPayment + lastPayment) * totalPeriods / 2;
                totalInterest = totalRepayable - principal;
            }
        }

        // Update display
        $('#durationDisplay' + loanId).text(duration + ' ' + freqLabels[frequency]);
        $('#periodicPaymentDisplay' + loanId).text(formatCDF(periodicPayment));
        $('#interest' + loanId).text(formatCDF(totalInterest));
        $('#total' + loanId).text(formatCDF(totalRepayable));
        $('#rateDisplay' + loanId).text(method === 'pato_ndogo'
            ? '10 % ' + translations.per30days.toLowerCase()
            : rate + ' % ' + ratePeriodLabels[frequency].toLowerCase());

        // Show/hide adjusted amount row for pato_ndogo daily
        if (method === 'pato_ndogo') {
            $('#adjustedAmountRow' + loanId).show();

            // Update adjusted amount summary
            const theoreticalAmount = parseFloat($('#theoretical_daily_amount' + loanId).val());
            const adjustedAmount = currentAdjustedAmount(theoreticalAmount);

            if (!isNaN(adjustedAmount) && adjustedAmount > 0 && !isNaN(theoreticalAmount)) {
                $('#adjustedDisplay' + loanId).text(formatCDF(adjustedAmount));
                $('#theoreticalDisplay' + loanId).text(formatCDF(theoreticalAmount));

                const difference = adjustedAmount - theoreticalAmount;
                const totalSurplus = difference * duration;
                const gapLabel = difference >= 0 ? '(+) ' : '(-) ';
                $('#gapDisplay' + loanId).text(gapLabel + formatCDF(Math.abs(totalSurplus)).replace(' CDF', ''));
                $('#totalGapDisplay' + loanId).text(formatCDF(Math.abs(totalSurplus)));
                $('#gapLabel' + loanId).text(difference >= 0 ? '{{ __('surplus') }}:' : '{{ __('shortfall') }}:');
                $('#adjustedSummaryRow' + loanId).show();
            } else {
                $('#adjustedSummaryRow' + loanId).hide();
            }
        } else {
            $('#adjustedAmountRow' + loanId).hide();
            $('#adjustedSummaryRow' + loanId).hide();
        }

        // Show/hide late penalty row for daily flat_rate or pato_ndogo
        if (frequency === 'daily' && (method === 'flat_rate' || method === 'pato_ndogo')) {
            $('#latePenaltyRow' + loanId).show();
        } else {
            $('#latePenaltyRow' + loanId).hide();
        }
    }

    // Initial calculation
    calculateLoan(loanId);
})({{ $loan->id }}, {{ $loan->amount_applied }});
@endforeach
</script>
@endpush
