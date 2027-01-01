<?php

namespace App\Http\Controllers\Concerns;

use App\Models\LoanApplication;
use App\Services\LoanPenaltyService;
use Illuminate\Support\Collection;

/** What loans still owe today, late penalties included; nothing is saved. */
trait CountsDebt
{
    /** Needs every installment loaded. */
    private function withPenalties(LoanApplication $loan): LoanApplication
    {
        LoanPenaltyService::applyCurrentPenalties($loan);
        // Lend the loan to its installments: their amounts depend on it
        $loan->repayments->each(fn ($repayment) => $repayment->setRelation('loanApplication', $loan));

        return $loan;
    }

    /**
     * What these loans still owe today: "due" is everything to pay today, late amounts and penalties included.
     *
     * @return array{paid: float, remaining: float, penalties: float, total: float, due: float, late_days: int, past_days: int, next: ?\Carbon\Carbon}
     */
    private function owed(Collection $loans): array
    {
        $sums = $loans->map->collectionSummary();
        $unpaid = $loans->flatMap->repayments->filter(fn ($repayment) => $repayment->collectable_amount > 0);
        $late = $unpaid->filter->is_overdue->min('due_date');

        return collect(['paid', 'remaining', 'penalties', 'total'])->mapWithKeys(fn ($key) => [$key => (float) $sums->sum($key)])->all() + [
            'due' => (float) $unpaid->filter(fn ($repayment) => $repayment->due_date <= today())->sum('collectable_amount'),
            'late_days' => $late ? (int) round($late->copy()->startOfDay()->diffInDays(today())) : 0,
            'past_days' => $late ? (int) $loans->max('past_end_days') : 0,
            'next' => $unpaid->min('due_date'),
        ];
    }
}
