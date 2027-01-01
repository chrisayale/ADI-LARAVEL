<?php

namespace App\Services;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use Carbon\Carbon;

class LoanPenaltyService
{
    /** Daily loans: late days charged at most on one loan, whatever its installments. Then the debt stops growing. */
    public const MAX_DAYS = 30;

    /** Installments of a loan, read once per loan object. */
    private static ?\WeakMap $installments = null;

    /**
     * Late penalty of one installment.
     *
     * A loan pays one penalty per day late (per started week or month for weekly and
     * monthly loans), however many installments are late. See penaltiesFor().
     *
     * @param LoanRepayment $repayment
     * @param Carbon|null $paymentDate
     * @return float
     */
    public static function calculatePenalty(LoanRepayment $repayment, $paymentDate = null): float
    {
        if (!$repayment->is_overdue) {
            return 0;
        }

        return self::penaltiesFor($repayment->loanApplication, $paymentDate)[$repayment->id] ?? 0;
    }

    /**
     * Penalty of every unpaid late installment of a loan, by installment id.
     *
     * Each late day counts once and is carried by the oldest unpaid installment. When it
     * is paid, the next late one carries on from that day: no day is counted twice, and
     * none is lost. Daily loans stop at MAX_DAYS.
     *
     * @return array<int, float>
     */
    private static function penaltiesFor(LoanApplication $loan, $asOfDate = null): array
    {
        $amount = (float) ($loan->late_penalty_amount ?? 0);
        if (!$loan->apply_late_penalty || $amount <= 0) {
            return [];
        }

        $today = ($asOfDate ?? now())->copy()->startOfDay();
        $penalties = [];
        $lateSince = null;    // first due date of the current stretch of late days
        $countedUntil = null; // last late day already carried by an older installment
        // What may still be charged, once the penalties of the paid installments are taken off
        $room = $loan->repayment_frequency === 'daily'
            ? max(0, $amount * self::MAX_DAYS - self::installments($loan)->where('status', 'paid')->sum('penalty_amount'))
            : INF;

        foreach (self::installments($loan) as $installment) {
            $due = $installment->due_date->copy()->startOfDay();
            $isPaid = $installment->status === 'paid';
            // Without a payment date, a paid installment is taken as paid on time
            $end = $isPaid ? ($installment->paid_date?->copy()->startOfDay() ?? $due) : $today;

            if ($end <= $due) {
                continue; // never late
            }

            if ($countedUntil === null || $due >= $countedUntil) {
                $lateSince = $countedUntil = $due; // the loan was up to date in between
            }

            if (!$isPaid) {
                $periods = self::periods($loan, $lateSince, $end) - self::periods($loan, $lateSince, $countedUntil);
                $penalties[$installment->id] = round(min($room, $amount * max(0, $periods)), 2);
                $room -= $penalties[$installment->id];
            }

            $countedUntil = $countedUntil->max($end);
        }

        return $penalties;
    }

    /** Whole calendar days, or started weeks or months: nothing is owed on the due date itself. */
    private static function periods(LoanApplication $loan, Carbon $from, Carbon $to): int
    {
        $days = (int) round($from->diffInDays($to));

        return match ($loan->repayment_frequency) {
            'daily' => $days,
            'weekly' => (int) ceil($days / 7),
            default => (int) ceil($days / 30),
        };
    }

    /**
     * All the installments, oldest first. Pages often load only some of them on the loan,
     * and the paid ones are needed to know which days were already counted.
     */
    private static function installments(LoanApplication $loan)
    {
        self::$installments ??= new \WeakMap();

        return self::$installments[$loan] ??= $loan->repayments()->reorder('due_date')->orderBy('installment_number')->get();
    }

    /**
     * Check if a repayment has unpaid penalty.
     *
     * @param LoanRepayment $repayment
     * @return bool
     */
    public static function hasUnpaidPenalty(LoanRepayment $repayment): bool
    {
        return $repayment->penalty_amount > 0 && $repayment->amount_paid < ($repayment->effective_amount_due + $repayment->penalty_amount);
    }

    /**
     * Get total outstanding including penalties for a loan.
     *
     * @param LoanApplication $loan
     * @return float
     */
    public static function getTotalOutstandingWithPenalties(LoanApplication $loan): float
    {
        $total = 0;

        foreach ($loan->repayments as $repayment) {
            if (in_array($repayment->status, ['pending', 'partial'])) {
                $balance = $repayment->effective_amount_due - $repayment->amount_paid;
                $penalty = $repayment->is_overdue ? self::calculatePenalty($repayment) : 0;
                $total += $balance + $penalty;
            }
        }

        return round($total, 2);
    }

    /**
     * Calculate penalty for partial payment scenario.
     * When a partial payment is made on an overdue installment,
     * the penalty must be calculated and added to the balance.
     *
     * @param LoanRepayment $repayment
     * @param float $paymentAmount
     * @param Carbon|null $paymentDate
     * @return array ['penalty' => float, 'remaining_balance' => float, 'status' => string]
     */
    public static function calculatePartialPaymentWithPenalty(LoanRepayment $repayment, float $paymentAmount, $paymentDate = null): array
    {
        $paymentDate = $paymentDate ?? now();

        // Calculate applicable penalty
        $penalty = self::calculatePenalty($repayment, $paymentDate);

        // Total amount due including penalty
        $totalDue = $repayment->effective_amount_due + $penalty;

        // Balance before this payment
        $currentBalance = $totalDue - $repayment->amount_paid;

        // Apply payment
        $paymentToApply = min($paymentAmount, $currentBalance);
        $newAmountPaid = $repayment->amount_paid + $paymentToApply;
        $remainingBalance = $totalDue - $newAmountPaid;

        // Determine new status
        $status = 'pending';
        if ($newAmountPaid >= $totalDue) {
            $status = 'paid';
        } elseif ($newAmountPaid > 0) {
            $status = 'partial';
        }

        return [
            'penalty' => $penalty,
            'total_due' => $totalDue,
            'payment_applied' => $paymentToApply,
            'new_amount_paid' => $newAmountPaid,
            'remaining_balance' => max(0, $remainingBalance),
            'status' => $status
        ];
    }

    /**
     * Apply penalty to a repayment and update its penalty_amount.
     *
     * @param LoanRepayment $repayment
     * @param Carbon|null $paymentDate
     * @return float The penalty amount applied
     */
    public static function applyPenalty(LoanRepayment $repayment, $paymentDate = null): float
    {
        $penalty = self::calculatePenalty($repayment, $paymentDate);

        if ($penalty > 0) {
            $repayment->penalty_amount = $penalty;
            $repayment->save();
        }

        return $penalty;
    }

    /**
     * Set today's penalties on the loan's loaded repayments, without saving.
     * Use this to display a loan: viewing a page must never write to the database.
     *
     * @param LoanApplication $loan
     * @param Carbon|null $asOfDate
     * @return LoanApplication The same loan, for chaining
     */
    public static function applyCurrentPenalties(LoanApplication $loan, $asOfDate = null): LoanApplication
    {
        $asOfDate = $asOfDate ?? now();

        foreach ($loan->repayments as $repayment) {
            if (!in_array($repayment->status, ['pending', 'partial']) || $repayment->due_date >= $asOfDate) {
                continue;
            }

            // Lend the loan to the repayment to avoid one query per installment, then
            // take it back so that JSON responses do not nest the loan in each repayment.
            $hadLoan = $repayment->relationLoaded('loanApplication');
            if (!$hadLoan) {
                $repayment->setRelation('loanApplication', $loan);
            }

            $repayment->penalty_amount = self::calculatePenalty($repayment, $asOfDate);

            if (!$hadLoan) {
                $repayment->unsetRelation('loanApplication');
            }
        }

        return $loan;
    }

    /**
     * Recalculate and save penalties for all overdue repayments of a loan.
     * Only call this when processing a payment; to display a loan, use
     * applyCurrentPenalties().
     *
     * @param LoanApplication $loan
     * @param Carbon|null $asOfDate
     * @return int Number of repayments updated
     */
    public static function syncPenaltiesForLoan(LoanApplication $loan, $asOfDate = null): int
    {
        $asOfDate = $asOfDate ?? now();
        $updated = 0;

        $overdueRepayments = $loan->repayments()
            ->whereIn('status', ['pending', 'partial'])
            ->where('due_date', '<', $asOfDate)
            ->get();

        foreach ($overdueRepayments as $repayment) {
            $newPenalty = self::calculatePenalty($repayment, $asOfDate);
            if ($repayment->penalty_amount != $newPenalty) {
                $repayment->penalty_amount = $newPenalty;
                $repayment->save();
                $updated++;
            }
        }

        return $updated;
    }
}