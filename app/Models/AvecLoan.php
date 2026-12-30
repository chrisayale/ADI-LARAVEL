<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** The fee is added once, for the whole duration; the borrower then pays what they want before the last day. */
class AvecLoan extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:2', 'fee' => 'decimal:2', 'late_fees' => 'decimal:2', 'rebate' => 'decimal:2', 'lost' => 'decimal:2',
        'lent_on' => 'date', 'due_on' => 'date', 'closed_on' => 'date',
    ];

    public function member()
    {
        return $this->belongsTo(AvecMember::class, 'avec_member_id');
    }

    public function repayments()
    {
        return $this->hasMany(AvecEntry::class)->where('type', 'repayment');
    }

    public function paid(): float
    {
        return round((float) $this->repayments()->sum('amount'), 2);
    }

    public function balance(): float
    {
        return $this->closed_on ? 0.0 : max(0, round($this->amount + $this->fee + $this->late_fees - $this->paid(), 2));
    }

    /** Repaid early: the fee of each full month left is given back. */
    public function rebateOn(CarbonInterface $day): float
    {
        if ($day >= $this->due_on || $this->late_periods > 0) {
            return 0.0;
        }
        $months = 0;
        while ($months < $this->months && $day->copy()->addMonthsNoOverflow($months + 1) <= $this->due_on) {
            $months++;
        }

        return min($this->balance(), round($this->fee / $this->months * $months, 2));
    }

    /** What closes the loan that day. */
    public function payoff(CarbonInterface $day): float
    {
        return round($this->balance() - $this->rebateOn($day), 2);
    }

    /** Months late, each month started counting as a full one. */
    public function periodsLate(CarbonInterface $day): int
    {
        $periods = 0;
        while ($day > $this->due_on->copy()->addMonthsNoOverflow($periods)) {
            $periods++;
        }

        return $periods;
    }
}
