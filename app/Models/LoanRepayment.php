<?php

namespace App\Models;

use App\Services\LoanPenaltyService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoanRepayment extends Model
{
    use HasFactory, \App\Models\Concerns\BelongsToSacco;

    protected $fillable = [
        'principal_due',
        'interest_due',
        'repayment_number',
        'loan_application_id',
        'sacco_id',
        'installment_number',
        'amount_due',
        'adjusted_amount',
        'difference_amount',
        'difference_type',
        'amount_paid',
        'penalty_amount',
        'total_paid',
        'due_date',
        'paid_date',
        'receipt_number',
        'recorded_by',
        'status',
        'notes'
    ];

    protected $casts = [
        'amount_due' => 'decimal:2',
        'adjusted_amount' => 'decimal:2',
        'difference_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'due_date' => 'date',
        'paid_date' => 'date'
    ];

    public function loanApplication()
    {
        return $this->belongsTo(LoanApplication::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function transaction()
    {
        return $this->hasOne(PaymentTransaction::class, 'loan_repayment_id');
    }

    public function getBalanceAttribute()
    {
        return $this->amount_due - $this->amount_paid;
    }

    public function getIsOverdueAttribute()
    {
        return in_array($this->status, ['pending', 'overdue', 'partial']) && $this->due_date < today();
    }

    public function getProgressPercentageAttribute()
    {
        if ($this->amount_due == 0) return 0;
        return round(($this->amount_paid / $this->amount_due) * 100, 2);
    }

    // Accessors for adjustment tracking
    public function getHasAdjustmentAttribute()
    {
        return $this->adjusted_amount !== null && $this->adjusted_amount != $this->amount_due;
    }

    public function getEffectiveAmountDueAttribute()
    {
        // Return adjusted_amount if set, otherwise amount_due
        return $this->adjusted_amount ?? $this->amount_due;
    }

    /**
     * Amount planned when the loan was granted: the practical rounded amount for
     * Pato Ndogo loans, the exact amount due for the others.
     */
    public function getPlannedAmountAttribute()
    {
        $loan = $this->loanApplication;

        return $loan?->uses_fixed_installments
            ? round($loan->adjusted_daily_amount ?? LoanApplication::roundedDailyAmount((float) $this->amount_due), 2)
            : (float) $this->amount_due;
    }

    /**
     * Lowest amount a treasurer may set: never below the planned amount, unless
     * the installment is already lower.
     */
    public function getMinimumAdjustedAmountAttribute()
    {
        return min((float) $this->effective_amount_due, $this->planned_amount);
    }

    /**
     * Get remaining principal balance (excluding penalties)
     */
    public function getPrincipalBalanceAttribute()
    {
        return max(0, $this->effective_amount_due - $this->amount_paid);
    }

    /**
     * Calculate and return the current late penalty based on days overdue
     */
    public function getCalculatedPenaltyAttribute()
    {
        if (!$this->loanApplication || !$this->loanApplication->apply_late_penalty) {
            return 0;
        }

        if (!$this->is_overdue) {
            return 0;
        }

        return LoanPenaltyService::calculatePenalty($this);
    }

    /**
     * Penalty charged on this installment: it grows until the installment is paid,
     * then stays as it was that day. Paying the installment does not cancel it.
     */
    public function getChargedPenaltyAttribute(): float
    {
        return (float) ($this->status === 'paid' ? $this->penalty_amount : $this->calculated_penalty);
    }

    /** Part of the penalty not paid yet (total_paid includes penalties, amount_paid does not). */
    public function getUnpaidPenaltyAttribute(): float
    {
        return max(0, round($this->charged_penalty - ($this->total_paid - $this->amount_paid), 2));
    }

    /** Everything a collector may still collect on this installment. */
    public function getCollectableAmountAttribute(): float
    {
        return round(($this->status === 'paid' ? 0 : $this->principal_balance) + $this->unpaid_penalty, 2);
    }

    /** Installments with money left to collect, penalties included. */
    public function scopeCollectable($query)
    {
        return $query->where(fn ($query) => $query
            ->whereIn('status', ['pending', 'partial'])
            ->orWhereRaw('penalty_amount - (total_paid - amount_paid) > 0.004'));
    }

    public function getSurplusBalanceAttribute()
    {
        // Cumulative surplus across all repayments for this loan
        if (!$this->loanApplication) return $this->difference_amount;
        return $this->loanApplication->repayments->sum('difference_amount');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOverdue($query)
    {
        return $query->whereIn('status', ['pending', 'partial', 'overdue'])
                     ->where('due_date', '<', today()->toDateString());
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }
}
