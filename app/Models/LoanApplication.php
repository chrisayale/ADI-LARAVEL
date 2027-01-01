<?php
// app/Models/LoanApplication.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoanApplication extends Model
{
    use HasFactory, SoftDeletes, \App\Models\Concerns\BelongsToSacco;

    protected $fillable = [
        'application_number',
        'user_id',
        'treasurer_id',
        'sacco_id',
        'amount_applied',
        'amount_approved',
        'interest_rate',
        'duration_months',
        'duration_value',
        'repayment_frequency',
        'amortization_method',
        'monthly_repayment',
        'total_repayable',
        'purpose',
        'has_collateral',
        'collateral_type',
        'collateral_description',
        'collateral_value',
        'status',
        'verified_by',
        'verified_at',
        'verification_notes',
        'approved_by',
        'approved_at',
        'approval_notes',
        'disbursed_by',
        'disbursed_at',
        'first_payment_date',
        'maturity_date',
        'apply_late_penalty',
        'late_penalty_amount',
        'adjusted_daily_amount',
        'theoretical_daily_amount',
        'total_surplus_amount',
        'surplus_type',
        'surplus_to_penalties',
        'surplus_to_savings',
        'surplus_refunded',
        'surplus_settled_at',
        'surplus_settled_by',
        'created_by',
        'assigned_at',
        'rejection_reason',
        'rejected_by',
        'rejected_at',
        'incomplete',
    ];

    protected $casts = [
        'amount_applied' => 'decimal:2',
        'amount_approved' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'monthly_repayment' => 'decimal:2',
        'total_repayable' => 'decimal:2',
        'collateral_value' => 'decimal:2',
        'adjusted_daily_amount' => 'decimal:2',
        'theoretical_daily_amount' => 'decimal:2',
        'total_surplus_amount' => 'decimal:2',
        'surplus_to_penalties' => 'decimal:2',
        'surplus_to_savings' => 'decimal:2',
        'surplus_refunded' => 'decimal:2',
        'surplus_settled_at' => 'datetime',
        'has_collateral' => 'boolean',
        'assigned_at' => 'datetime',
        'rejected_at' => 'datetime',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'first_payment_date' => 'date',
        'maturity_date' => 'date',
        'apply_late_penalty' => 'boolean',
        'late_penalty_amount' => 'decimal:2',
        'incomplete' => 'boolean',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function treasurer()
    {
        return $this->belongsTo(User::class, 'treasurer_id');
    }


    // In app/Models/LoanApplication.php

public function approve($data)
{
    // Calculate repayment based on frequency and amortization method
    $principal = $data['amount_approved'];
    $annualRate = $data['interest_rate'] / 100;
    $frequency = $data['repayment_frequency'] ?? 'monthly';
    $durationValue = $data['duration_value'] ?? $data['duration_months'] ?? 12;
    $amortizationMethod = $data['amortization_method'] ?? 'french';

    $calculation = $this->calculateRepayment($principal, $annualRate, $frequency, $durationValue, $amortizationMethod);

    $this->update([
        'amount_approved' => $data['amount_approved'],
        'interest_rate' => $data['interest_rate'],
        'duration_months' => $frequency === 'monthly' ? $durationValue : null,
        'duration_value' => $durationValue,
        'repayment_frequency' => $frequency,
        'amortization_method' => $amortizationMethod,
        'monthly_repayment' => round($calculation['periodic_payment'], 2),
        'total_repayable' => round($calculation['total_repayable'], 2),
        'status' => 'approved',
        'approved_by' => auth()->id(),
        'approved_at' => now(),
        'approval_notes' => $data['approval_notes'] ?? null,
        'first_payment_date' => $calculation['first_payment_date'],
        'maturity_date' => $calculation['maturity_date']
    ]);

    // Create repayment schedule - THIS SHOULD BE CALLED HERE
    $this->createRepaymentSchedule();
}

public function calculateRepayment($principal, $annualRate, $frequency, $durationValue, $amortizationMethod = 'french')
{
    // Cast numeric parameters to ensure correct types for PHP 8.4 / Carbon
    $principal = (float) $principal;
    $annualRate = (float) $annualRate;
    $durationValue = (int) $durationValue;

    // AUTO-CALCULATE INTEREST RATE for Daily Flat Rate
    // When frequency is daily AND amortization is flat_rate: Taux (%) = (Durée en jours / 30) * 10%
    $isDailyFlatRate = ($frequency === 'daily' && $amortizationMethod === 'flat_rate');
    if ($isDailyFlatRate) {
        // Override annualRate based on duration in days: Taux (%) = (Durée en jours / 30) * 10%
        $annualRate = (($durationValue / 30) * 10) / 100;
    }

    switch ($frequency) {
        case 'daily':
            // Use 365 days for daily frequency
            $periodicRate = $annualRate / 365;
            $periods = $durationValue;
            $firstPaymentDate = now()->addDay();
            $maturityDate = now()->addDays($durationValue);
            break;
        case 'weekly':
            $periodicRate = $annualRate / 52;
            $periods = $durationValue;
            $firstPaymentDate = now()->addWeek();
            $maturityDate = now()->addWeeks($durationValue);
            break;
        case 'monthly':
        default:
            $periodicRate = $annualRate / 12;
            $periods = $durationValue;
            $firstPaymentDate = now()->addMonth();
            $maturityDate = now()->addMonths($durationValue);
            break;
    }

    switch ($amortizationMethod) {
        case 'flat_rate':
            if ($isDailyFlatRate) {
                // DAILY FLAT RATE: Special calculation per requirements
                // Intérêt Total = Capital × Taux (%)
                // Montant Total = Capital + Intérêt Total
                // Paiement Journalier = Montant Total / Nombre de Jours
                // Part Capital journalier = Capital / Nombre de jours
                // Part Intérêt journalier = Intérêt Total / Nombre de jours
                // annualRate is already the full rate (e.g., 0.10 for 30 days, 0.20 for 60 days)
                $totalInterest = $principal * $annualRate;
                $totalRepayable = $principal + $totalInterest;
                $periodicPayment = $totalRepayable / $periods;
            } else {
                // Regular flat rate (weekly/monthly)
                // Flat Rate: Interest calculated on original principal for each period
                // Periodic interest = Principal × Periodic Rate
                // Periodic principal = Principal / Periods
                // Periodic payment = Periodic principal + Periodic interest
                $periodicPrincipal = $principal / $periods;
                $periodicInterest = $principal * $periodicRate;
                $periodicPayment = $periodicPrincipal + $periodicInterest;
                $totalInterest = $periodicInterest * $periods;
                $totalRepayable = $principal + $totalInterest;
            }
            break;

        case 'pato_ndogo':
            // Pato Ndogo: Exact Theoretical Calculation (No Compounding)
            // Rate = (Duration in days / 30) * 10%, whatever the frequency
            // THEORETICAL (Exact, no rounding):
            //   Total with interest = Principal * (1 + Rate) where Rate = (Days/30) * 10%
            //   Daily Theoretical = Total / Days (exact division, all decimals preserved)
            //   Daily Constant Principal = Principal / Days
            //   Daily Constant Interest = Total Interest / Days
            // ADJUSTED: Practical rounded amount (e.g., 4000 CDF/day)
            // GAP = Adjusted - Theoretical

            // Theoretical calculation: Simple interest over period, divided equally
            $theoreticalRate = self::patoNdogoRate($frequency, $durationValue); // e.g., 0.10 for 30 days
            $theoreticalTotalInterest = $principal * $theoreticalRate; // Exact: 100000 * 0.10 = 10000
            $theoreticalTotalRepayable = $principal + $theoreticalTotalInterest; // Exact: 110000
            $theoreticalPeriodicPayment = $theoreticalTotalRepayable / $periods; // Exact: 110000/30 = 3666.6666...

            // Constant components (exact, no rounding)
            $periodicPrincipal = $principal / $periods; // 100000/30 = 3333.3333...
            $periodicInterest = $theoreticalTotalInterest / $periods; // 10000/30 = 333.3333...
            $theoreticalPeriodicPayment = $periodicPrincipal + $periodicInterest; // 3666.6666...

            // For calculateRepayment, return theoretical values (exact)
            $periodicPayment = $theoreticalPeriodicPayment;
            $totalInterest = $theoreticalTotalInterest;
            $totalRepayable = $theoreticalTotalRepayable;
            break;

        case 'constant_capital':
            // Constant Capital (Constant Principal): Fixed principal per period, decreasing interest
            // Periodic principal = Principal / Periods
            // Periodic interest = Remaining balance × Periodic Rate
            // We'll return the first period's payment as reference
            $periodicPrincipal = $principal / $periods;
            $firstPeriodInterest = $principal * $periodicRate;
            $periodicPayment = $periodicPrincipal + $firstPeriodInterest; // First payment amount
            // Total interest = sum of declining balance interest
            $totalInterest = 0;
            $remainingBalance = $principal;
            for ($i = 1; $i <= $periods; $i++) {
                $totalInterest += $remainingBalance * $periodicRate;
                $remainingBalance -= $periodicPrincipal;
            }
            $totalRepayable = $principal + $totalInterest;
            break;

        case 'french':
        default:
            // French (Standard amortization): Constant payment, declining interest, increasing principal
            if ($periodicRate > 0) {
                $periodicPayment = $principal * $periodicRate * pow(1 + $periodicRate, $periods) / (pow(1 + $periodicRate, $periods) - 1);
            } else {
                $periodicPayment = $principal / $periods;
            }
            $totalRepayable = $periodicPayment * $periods;
            $totalInterest = $totalRepayable - $principal;
            break;
    }

    return [
        'periodic_payment' => $periodicPayment,
        'total_repayable' => $totalRepayable,
        'total_interest' => $totalInterest,
        'periodic_rate' => $periodicRate,
        'periods' => $periods,
        'amortization_method' => $amortizationMethod,
        'first_payment_date' => $firstPaymentDate,
        'maturity_date' => $maturityDate
    ];
}

/** The request sent on WhatsApp that the office still has to complete with this member. */
public static function incompleteFor(int $userId): ?self
{
    return self::allSaccos()->where('user_id', $userId)->where('status', 'pending')->where('incomplete', true)->latest('id')->first();
}

/** What the member already chose on WhatsApp, to finish the request with the form. */
public function formValues(): array
{
    return [
        'user_id' => $this->user_id,
        'amount_applied' => (float) $this->amount_applied,
        'amortization_method' => $this->amortization_method,
        'repayment_frequency' => $this->repayment_frequency,
        'duration_value' => $this->duration_value,
        'interest_rate' => (float) $this->interest_rate,
        'apply_late_penalty' => $this->apply_late_penalty ? '1' : '0',
        'late_penalty_amount' => (float) $this->late_penalty_amount,
        // The exact amount the member agreed to; the office rounds it by hand when needed
        'adjusted_daily_amount' => (float) $this->theoretical_daily_amount,
        'keep_exact' => '1',
    ];
}

/**
 * Terms of a Pato Ndogo request. Without a chosen amount, the payment is rounded up.
 *
 * @return array{interest_rate: float, adjusted_daily_amount: float, theoretical_daily_amount: float, total_surplus_amount: float, surplus_type: string}
 */
public static function patoNdogoTerms(float $amount, string $frequency, int $periods, ?float $adjusted = null): array
{
    $rate = round(self::patoNdogoRate($frequency, $periods) * 100, 2);
    $exact = (new self)->calculateRepayment($amount, $rate / 100, $frequency, $periods, 'pato_ndogo')['periodic_payment'];
    $adjusted = round($adjusted ?? self::roundedDailyAmount($exact), 2);
    // The exact amount written with two decimals is not a rounding
    $surplus = round($adjusted - $exact, 2) > 0 ? round(($adjusted - $exact) * $periods, 2) : 0.0;

    return [
        'interest_rate' => $rate,
        'adjusted_daily_amount' => $adjusted,
        'theoretical_daily_amount' => round($exact, 2),
        'total_surplus_amount' => $surplus,
        'surplus_type' => $surplus > 0 ? 'surplus' : 'none',
    ];
}

/**
 * Pato Ndogo interest for the whole loan: 10% per month of 30 days.
 */
public static function patoNdogoRate(string $frequency, int $periods): float
{
    $daysPerPeriod = match ($frequency) {
        'daily' => 1,
        'weekly' => 7,
        default => 30,
    };

    return $periods * $daysPerPeriod / 30 * 0.10;
}

/**
 * Loans a collector works on: the active ones, and those repaid with penalties left.
 */
public function scopeCollectable($query, array $activeStatuses = ['disbursed'])
{
    return $query->where(fn ($query) => $query
        ->whereIn('status', $activeStatuses)
        ->orWhere(fn ($query) => $query
            ->where('status', 'completed')
            ->whereHas('repayments', fn ($repayments) => $repayments->collectable())));
}

/**
 * What the member paid and still owes today. Needs every installment loaded.
 *
 * @return array{paid: float, remaining: float, penalties: float, total: float}
 */
public function collectionSummary(): array
{
    $summary = ['paid' => 0, 'remaining' => 0, 'penalties' => 0, 'total' => 0];

    foreach ($this->repayments as $repayment) {
        // Lend the loan to the installment to avoid one query each
        $hadLoan = $repayment->relationLoaded('loanApplication');
        if (!$hadLoan) {
            $repayment->setRelation('loanApplication', $this);
        }

        $summary['paid'] += $repayment->amount_paid;
        $summary['penalties'] += $repayment->unpaid_penalty;
        $summary['total'] += $repayment->collectable_amount;

        if (!$hadLoan) {
            $repayment->unsetRelation('loanApplication');
        }
    }
    $summary['remaining'] = $summary['total'] - $summary['penalties'];

    return array_map(fn ($amount) => round($amount, 2), $summary);
}

/**
 * Pato Ndogo loans repaid in equal, rounded installments. Weekly and monthly
 * loans approved before this rule have no adjusted amount and keep their schedule.
 */
public function getUsesFixedInstallmentsAttribute(): bool
{
    return $this->amortization_method === 'pato_ndogo'
        && ($this->repayment_frequency === 'daily' || $this->adjusted_daily_amount !== null);
}

/**
 * Amount collected each period when no adjusted amount is given: the theoretical
 * amount rounded up to the next 100 CDF.
 */
public static function roundedDailyAmount(float $theoreticalAmount): float
{
    // Round to cents first, so that 5500.0000001 does not become 5600.
    return ceil(round($theoreticalAmount, 2) / 100) * 100;
}

/**
 * Move the installments so that they start when the member receives the money.
 * Installments are kept, not recreated: payments may already refer to them.
 */
public function startScheduleAtDisbursement(): void
{
    if (!$this->repayments()->exists()) {
        $this->createRepaymentSchedule();
    }

    $frequency = $this->repayment_frequency ?? 'monthly';
    $dueDate = ($this->disbursed_at ?? now())->copy();
    $firstPaymentDate = null;

    foreach ($this->repayments()->orderBy('installment_number')->get() as $repayment) {
        $dueDate = match ($frequency) {
            'daily' => $dueDate->copy()->addDay(),
            'weekly' => $dueDate->copy()->addWeek(),
            default => $dueDate->copy()->addMonth(),
        };
        $firstPaymentDate ??= $dueDate;

        $repayment->due_date = $dueDate;
        if ($repayment->status !== 'paid') {
            // Nothing can be late before the money was handed over.
            $repayment->penalty_amount = 0;
            if ($repayment->status === 'overdue') {
                $repayment->status = $repayment->amount_paid > 0 ? 'partial' : 'pending';
            }
        }
        $repayment->save();
    }

    $this->update(['first_payment_date' => $firstPaymentDate, 'maturity_date' => $dueDate]);
}

// Make sure createRepaymentSchedule method exists
public function createRepaymentSchedule()
{
    // Delete any existing repayments first
    $this->repayments()->delete();

    $frequency = $this->repayment_frequency ?? 'monthly';
    $durationValue = $this->duration_value ?? $this->duration_months ?? 12;
    $amortizationMethod = $this->amortization_method ?? 'french';
    $principal = $this->amount_approved;
    $annualRate = $this->interest_rate / 100;

    // AUTO-CALCULATE INTEREST RATE for Daily Flat Rate
    // When frequency is daily AND amortization is flat_rate: Taux (%) = (Durée en jours / 30) * 10%
    $isDailyFlatRate = ($frequency === 'daily' && $amortizationMethod === 'flat_rate');
    $isPatoNdogo = ($amortizationMethod === 'pato_ndogo');
    if ($isDailyFlatRate) {
        // Override annualRate based on duration in days: Taux (%) = (Durée en jours / 30) * 10%
        $annualRate = (($durationValue / 30) * 10) / 100;
    }

    // Calculate periodic rate based on frequency
    switch ($frequency) {
        case 'daily':
            $periodicRate = $annualRate / 365;
            break;
        case 'weekly':
            $periodicRate = $annualRate / 52;
            break;
        case 'monthly':
        default:
            $periodicRate = $annualRate / 12;
            break;
    }

    $dueDate = match ($frequency) {
        'daily' => now()->addDay(),
        'weekly' => now()->addWeek(),
        'monthly' => now()->addMonth(),
        default => now()->addMonth()
    };

    $remainingBalance = $principal;

    // Pre-calculate values for daily flat rate
    if ($isDailyFlatRate) {
        $totalInterest = $principal * $annualRate;
        $totalRepayable = $principal + $totalInterest;
        $dailyPayment = $totalRepayable / $durationValue;
        $dailyPrincipal = $principal / $durationValue;
        $dailyInterest = $totalInterest / $durationValue;
    }

    // Pre-calculate for Pato Ndogo (Exact Theoretical - Simple Division)
    if ($isPatoNdogo) {
        // Constant components - EXACT (no rounding)
        $dailyPrincipal = $principal / $durationValue; // Constant principal per day
        $theoreticalRate = self::patoNdogoRate($frequency, (int) $durationValue); // e.g., 0.10
        $theoreticalTotalInterest = $principal * $theoreticalRate; // Total interest
        $dailyInterest = $theoreticalTotalInterest / $durationValue; // Constant interest per day
        $theoreticalDailyPayment = $dailyPrincipal + $dailyInterest; // Exact theoretical (3666.6666...)

        // Adjusted amount (from loan model, set during approval)
        $adjustedDailyAmount = $this->adjusted_daily_amount ?? self::roundedDailyAmount($theoreticalDailyPayment);
    } else {
        // For other loans, ensure adjustedDailyAmount is defined
        $adjustedDailyAmount = null;
    }

    for ($i = 1; $i <= $durationValue; $i++) {
        $amountDue = 0;
        $principalDue = 0;
        $interestDue = 0;

        switch ($amortizationMethod) {
            case 'flat_rate':
                if ($isDailyFlatRate) {
                    // DAILY FLAT RATE: Equal daily payments with equal principal and interest portions
                    $amountDue = $dailyPayment;
                    $principalDue = $dailyPrincipal;
                    $interestDue = $dailyInterest;
                } else {
                    // Flat Rate: Constant principal + constant interest
                    $principalDue = $principal / $durationValue;
                    $interestDue = $principal * $periodicRate;
                    $amountDue = $principalDue + $interestDue;
                }
                break;

            case 'pato_ndogo':
                // Pato Ndogo: Exact Theoretical (Simple Division) - No Compounding
                // Constant Principal = Principal / Periods
                // Constant Interest = Total Interest / Periods
                // Theoretical Amount = Constant Principal + Constant Interest (EXACT, all decimals)
                // Adjusted Amount = Practical rounded (stored in loan->adjusted_daily_amount)
                // Gap = Adjusted - Theoretical
                // Stored amount_due = Theoretical Amount EXACT

                $principalDue = $dailyPrincipal;
                $interestDue = $dailyInterest;
                $amountDue = $theoreticalDailyPayment;
                break;

            case 'constant_capital':
                // Constant Capital: Fixed principal, declining interest
                $principalDue = $principal / $durationValue;
                $interestDue = $remainingBalance * $periodicRate;
                $amountDue = $principalDue + $interestDue;
                $remainingBalance -= $principalDue;
                break;

            case 'french':
            default:
                // French: Constant payment, declining interest, increasing principal
                if ($periodicRate > 0) {
                    $amountDue = $principal * $periodicRate * pow(1 + $periodicRate, $durationValue) / (pow(1 + $periodicRate, $durationValue) - 1);
                } else {
                    $amountDue = $principal / $durationValue;
                }
                $interestDue = $remainingBalance * $periodicRate;
                $principalDue = $amountDue - $interestDue;
                $remainingBalance -= $principalDue;
                break;
        }

        // Prepare repayment data
        $repaymentData = [
            'repayment_number' => 'RPT-' . $this->id . '-' . str_pad($i, 3, '0', STR_PAD_LEFT),
            'sacco_id' => $this->sacco_id,
            'installment_number' => $i,
            'amount_due' => round($amountDue, 2),
            'principal_due' => isset($principalDue) ? round($principalDue, 6) : null,
            'interest_due' => isset($interestDue) ? round($interestDue, 6) : null,
            'due_date' => $dueDate->copy(),
            'status' => 'pending'
        ];

        // For Pato Ndogo loans, set the adjusted_amount to the practical amount
        if ($isPatoNdogo && isset($adjustedDailyAmount)) {
            $repaymentData['adjusted_amount'] = round($adjustedDailyAmount, 2);
            // Also set difference_amount and difference_type to track the gap
            $difference = round($adjustedDailyAmount - $amountDue, 2);
            $repaymentData['difference_amount'] = $difference;
            $repaymentData['difference_type'] = $difference > 0 ? 'surplus' : ($difference < 0 ? 'shortfall' : 'none');
        }

        $this->repayments()->create($repaymentData);

        $dueDate = match ($frequency) {
            'daily' => $dueDate->copy()->addDay(),
            'weekly' => $dueDate->copy()->addWeek(),
            'monthly' => $dueDate->copy()->addMonth(),
            default => $dueDate->copy()->addMonth()
        };
    }
}

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function rejector()
    {
        return $this->belongsTo(User::class, 'rejected_by')->withTrashed();
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function disburser()
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    /** The repayment booklet in use: the last one paid. */
    public function booklet()
    {
        return $this->hasOne(LoanBooklet::class)->ofMany(['id' => 'max'], fn ($query) => $query->whereNull('cancelled_at'));
    }

      public function guarantors()
    {
        return $this->hasMany(LoanGuarantor::class);
    }

    public function approvedGuarantors()
    {
        return $this->hasMany(LoanGuarantor::class)->where('status', 'approved');
    }

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class);
    }

    public function paidRepayments()
    {
        return $this->hasMany(LoanRepayment::class)->where('status', 'paid');
    }

    public function overdueRepayments()
    {
        return $this->hasMany(LoanRepayment::class)
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date', '<', today()->toDateString());
    }

    public function defaulterTracking()
    {
        return $this->hasOne(DefaulterTracking::class, 'loan_application_id');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeUnderVerification($query)
    {
        return $query->where('status', 'under_verification');
    }

    public function scopeVerified($query)
    {
        return $query->where('status', 'verified');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeDisbursed($query)
    {
        return $query->where('status', 'disbursed');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeDefaulted($query)
    {
        return $query->where('status', 'defaulted');
    }

    /** Loans given to a member, or ready to be. */
    public const GRANTED = ['approved', 'disbursed', 'completed', 'defaulted'];

    /** Loans on which members still owe money. */
    public const RUNNING = ['disbursed', 'defaulted'];

    /** Running loans with at least one installment past its date. */
    public function scopeLate($query)
    {
        return $query->whereIn('status', self::RUNNING)->whereHas('repayments', fn ($repayments) => $repayments->overdue());
    }

    /** Adds late_since, the date of the oldest installment not paid on time. */
    public function scopeWithLateSince($query)
    {
        return $query->withMin(['repayments as late_since' => fn ($repayments) => $repayments->overdue()], 'due_date');
    }

    public function getLateDaysAttribute(): int
    {
        return $this->late_since ? (int) round(\Carbon\Carbon::parse($this->late_since)->startOfDay()->diffInDays(today())) : 0;
    }

    /** Days since the last installment should have been paid, on a loan that still runs. */
    public function getPastEndDaysAttribute(): int
    {
        return $this->maturity_date && in_array($this->status, self::RUNNING, true) && $this->maturity_date->lt(today())
            ? (int) round($this->maturity_date->copy()->startOfDay()->diffInDays(today())) : 0;
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', ['disbursed', 'approved']);
    }

    // Accessors
    public function getBalanceAttribute()
    {
        $totalPaid = $this->repayments->sum('amount_paid');
        $totalDue = $this->repayments->sum('effective_amount_due');
        return max(0, $totalDue - $totalPaid);
    }

    public function getProgressPercentageAttribute()
    {
        $totalPaid = $this->repayments->sum('amount_paid');
        $totalDue = $this->repayments->sum('effective_amount_due');
        if ($totalDue == 0) return 0;
        return round(($totalPaid / $totalDue) * 100, 2);
    }

    public function getIsOverdueAttribute()
    {
        return $this->repayments()
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date', '<', today()->toDateString())
            ->exists();
    }

    public function getDaysOverdueAttribute()
    {
        $oldestOverdue = $this->repayments()
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date', '<', today()->toDateString())
            ->orderBy('due_date')
            ->first();

        // Whole days, counted from the due date to today so the result is positive.
        return $oldestOverdue ? (int) round($oldestOverdue->due_date->diffInDays(today())) : 0;
    }

    /**
     * Get the duration period label in French based on repayment_frequency
     */
    public function getDurationPeriodLabelAttribute()
    {
        return match ($this->repayment_frequency) {
            'daily' => $this->duration_value <= 1 ? 'jour' : 'jours',
            'weekly' => $this->duration_value <= 1 ? 'semaine' : 'semaines',
            'monthly' => $this->duration_value <= 1 ? 'mois' : 'mois',
            default => 'mois'
        };
    }

    /**
     * Get the payment frequency label (translated) based on repayment_frequency
     */
    public function getPaymentFrequencyLabelAttribute()
    {
        return match ($this->repayment_frequency) {
            'daily' => __('daily_payment'),
            'weekly' => __('weekly_payment'),
            'monthly' => __('monthly_payment'),
            default => __('monthly_payment')
        };
    }

    /**
     * Get the effective periodic payment (adjusted for Pato Ndogo loans)
     */
    public function getEffectivePeriodicPaymentAttribute()
    {
        // For Pato Ndogo loans, use the adjusted amount
        if ($this->amortization_method === 'pato_ndogo') {
            return $this->adjusted_daily_amount ?? $this->monthly_repayment;
        }
        return $this->monthly_repayment;
    }

    /**
     * Get the full interest rate label with dynamic period
     */
    public function getInterestRateLabelAttribute()
    {
        if (!$this->interest_rate || !$this->duration_value) {
            return null;
        }
        return number_format($this->interest_rate, 2) . '% pour ' . $this->duration_value . ' ' . $this->duration_period_label;
    }

    // Methods
    public function assignTreasurer($treasurerId)
    {
        $this->update([
            'treasurer_id' => $treasurerId,
            'status' => 'under_verification'
        ]);
    }

    public function verify($notes = null)
    {
        $this->update([
            'status' => 'verified',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verification_notes' => $notes
        ]);
    }



    public function reject($notes)
    {
        $this->update([
            'status' => 'rejected',
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'verification_notes' => $notes
        ]);
    }

    public function disburse()
    {
        $this->update([
            'status' => 'disbursed',
            'disbursed_by' => auth()->id(),
            'disbursed_at' => now()
        ]);

        // Create repayment schedule
        $this->createRepaymentSchedule();
    }


    public function markAsDefaulted()
    {
        $this->update(['status' => 'defaulted']);

        // Create defaulter tracking record
        DefaulterTracking::updateOrCreate(
            ['loan_application_id' => $this->id],
            [
                'user_id' => $this->user_id,
                'sacco_id' => $this->sacco_id,
                'amount_overdue' => $this->balance,
                'days_overdue' => $this->days_overdue,
                'assigned_to' => $this->treasurer_id,
                'status' => 'new'
            ]
        );
    }

    public function checkAndUpdateDefaultStatus()
    {
        if ($this->status !== 'disbursed') return;

        $overdueDays = $this->days_overdue;

        if ($overdueDays >= 90) {
            $this->markAsDefaulted();
        } elseif ($overdueDays >= 60) {
            // Update defaulter tracking to final notice
            if ($this->defaulterTracking) {
                $this->defaulterTracking->update(['status' => 'final_notice']);
            }
        } elseif ($overdueDays >= 30) {
            // Update defaulter tracking to follow up
            if ($this->defaulterTracking) {
                $this->defaulterTracking->update(['status' => 'follow_up_2']);
            }
        } elseif ($overdueDays >= 15) {
            // Update defaulter tracking to first follow up
            if ($this->defaulterTracking) {
                $this->defaulterTracking->update(['status' => 'follow_up_1']);
            }
        }
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Force la génération dynamique unique - toujours écraser
            $year = date('Y');
            // Application numbers are unique across all SACCOs.
            $latest = self::allSaccos()->withTrashed()->where('application_number', 'like', "LN-{$year}-%")
                ->orderBy('id', 'desc')
                ->first();

            $nextNumber = $latest && preg_match('/-(\d+)$/', $latest->application_number, $matches)
                ? intval($matches[1]) + 1
                : 1;

            do {
                $num = 'LN-' . $year . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
                $nextNumber++;
            } while (self::allSaccos()->withTrashed()->where('application_number', $num)->exists());

            $model->application_number = $num;
        });
    }

    public function documents()
{
    return $this->hasMany(LoanDocument::class);
}

public function verifiedDocuments()
{
    return $this->hasMany(LoanDocument::class)->where('verification_status', 'verified');
}

public function pendingDocuments()
{
    return $this->hasMany(LoanDocument::class)->where('verification_status', 'pending');
}
}
