<?php

namespace App\Services;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use Illuminate\Support\Collection;

/**
 * A member may pay more than the selected installments. The excess goes to the
 * other unpaid installments of the same loan, oldest first, and a payment above
 * what is left on the loan is refused.
 */
class LoanOverpaymentService
{
    /**
     * Installments that receive the payment: the selected ones, then those
     * needed to absorb the excess. Call it once the loan is locked.
     *
     * @param array $selectedIds Installments chosen on the payment screen
     * @param bool $withPenalties Whether this payment also covers late penalties
     * @return array{0: Collection, 1: string|null} The installments, and a note about the excess
     * @throws \DomainException when the payment cannot be accepted as entered
     */
    public static function allocate(LoanApplication $loan, array $selectedIds, float $amount, bool $withPenalties = false): array
    {
        $installments = $loan->repayments()->orderBy('due_date')->orderBy('installment_number')->get();
        [$selected, $others] = $installments->partition(fn ($repayment) => in_array($repayment->id, $selectedIds));

        if ($selected->count() !== count(array_unique($selectedIds))) {
            throw new \DomainException(__('payment_single_loan_only'));
        }

        $balance = fn (LoanRepayment $repayment) => self::balance($repayment, $withPenalties);
        $others = $others->filter(fn ($repayment) => $balance($repayment) > 0);
        $remaining = round($selected->sum($balance) + $others->sum($balance), 2);

        if (round($amount, 2) > $remaining) {
            throw new \DomainException(__('payment_exceeds_loan_balance', [
                'amount' => number_format($amount, 2),
                'balance' => number_format($remaining, 2),
            ]));
        }

        $excess = round($amount - $selected->sum($balance), 2);
        if ($excess <= 0) {
            return [$selected->values(), null];
        }

        $left = $excess;
        $receiving = $others->takeWhile(function ($repayment) use (&$left, $balance) {
            $needed = $left > 0;
            $left = round($left - $balance($repayment), 2);

            return $needed;
        });

        return [
            $selected->concat($receiving)->values(),
            __('payment_excess_carried_over', [
                'amount' => number_format($excess, 2),
                'installments' => $receiving->pluck('installment_number')->implode(', '),
            ]),
        ];
    }

    private static function balance(LoanRepayment $repayment, bool $withPenalties): float
    {
        if ($repayment->status === 'paid') {
            return 0;
        }

        // total_paid includes penalties, amount_paid does not.
        $penalty = $withPenalties
            ? max(0, $repayment->calculated_penalty - ($repayment->total_paid - $repayment->amount_paid))
            : 0;

        return round($repayment->principal_balance + $penalty, 2);
    }
}
