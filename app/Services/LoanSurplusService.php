<?php

namespace App\Services;

use App\Models\LoanApplication;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pato Ndogo installments are rounded up, so the member pays slightly more than
 * the loan costs. Once the loan is repaid, that surplus is refunded, moved to
 * savings, or used to pay late penalties.
 */
class LoanSurplusService
{
    /** Surplus collected so far, counted on fully paid installments only. */
    public static function collected(LoanApplication $loan): float
    {
        // Without a duration, the exact installment is unknown
        if (!$loan->uses_fixed_installments || !$loan->duration_value) {
            return 0;
        }

        $paid = $loan->repayments->where('status', 'paid');
        $theoretical = $loan->calculateRepayment(
            $loan->amount_approved,
            0,
            $loan->repayment_frequency,
            $loan->duration_value,
            $loan->amortization_method
        )['periodic_payment'];

        return max(0, round($paid->sum('amount_paid') - $paid->count() * $theoretical, 2));
    }

    /** Penalties charged on the loan and not paid yet. */
    public static function unpaidPenalties(LoanApplication $loan): float
    {
        return round($loan->repayments->sum(fn ($repayment) => self::unpaidPenalty($repayment)), 2);
    }

    /** The surplus can be settled once, when every installment is paid. */
    public static function canSettle(LoanApplication $loan): bool
    {
        return $loan->status === 'completed'
            && $loan->surplus_settled_at === null
            && $loan->repayments->isNotEmpty()
            && $loan->repayments->every(fn ($repayment) => $repayment->status === 'paid')
            && self::collected($loan) > 0;
    }

    /**
     * @param string $destination 'refund' or 'savings', for what is left after penalties
     * @throws \DomainException when the surplus cannot be settled
     */
    public static function settle(LoanApplication $loan, string $destination, bool $payPenaltiesFirst, User $user): LoanApplication
    {
        return DB::transaction(function () use ($loan, $destination, $payPenaltiesFirst, $user) {
            // Lock first: a double click must not settle the surplus twice.
            $loan = LoanApplication::whereKey($loan->id)->lockForUpdate()->firstOrFail();
            $loan->load('repayments', 'user');

            if (!self::canSettle($loan)) {
                throw new \DomainException(__('surplus_cannot_be_settled'));
            }

            $remaining = self::collected($loan);
            $toPenalties = 0;

            if ($payPenaltiesFirst) {
                foreach ($loan->repayments->sortBy('installment_number') as $repayment) {
                    $payment = round(min($remaining, self::unpaidPenalty($repayment)), 2);
                    if ($payment > 0) {
                        // total_paid includes penalties, amount_paid does not.
                        $repayment->total_paid += $payment;
                        $repayment->save();
                        $toPenalties = round($toPenalties + $payment, 2);
                        $remaining = round($remaining - $payment, 2);
                    }
                }
            }

            $toSavings = $destination === 'savings' ? $remaining : 0;
            if ($toSavings > 0) {
                self::depositToSavings($loan, $toSavings, $user);
            }

            $loan->update([
                'surplus_to_penalties' => $toPenalties,
                'surplus_to_savings' => $toSavings,
                'surplus_refunded' => $destination === 'refund' ? $remaining : 0,
                'surplus_settled_at' => now(),
                'surplus_settled_by' => $user->id,
            ]);

            return $loan;
        });
    }

    private static function unpaidPenalty($repayment): float
    {
        return max(0, $repayment->penalty_amount - max(0, $repayment->total_paid - $repayment->amount_paid));
    }

    private static function depositToSavings(LoanApplication $loan, float $amount, User $user): void
    {
        $nextId = SavingsTransaction::allSaccos()->withTrashed()->max('id') + 1;
        $suffix = date('Ymd') . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);

        SavingsTransaction::create([
            'transaction_number' => 'TXN-' . $suffix,
            'user_id' => $loan->user_id,
            'sacco_id' => $loan->sacco_id,
            'amount' => $amount,
            'transaction_type' => 'deposit',
            'transaction_date' => now(),
            'receipt_number' => 'RCT-' . $suffix,
            'notes' => __('surplus_savings_note', ['loan' => $loan->application_number]),
            'recorded_by' => $user->id,
            'status' => 'approved',
            'balance_after' => $loan->user->total_savings + $amount,
        ]);
    }
}
