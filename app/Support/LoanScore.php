<?php

namespace App\Support;

use App\Models\LoanApplication;

/**
 * How a member repaid one loan, out of 100, to help decide about the next one. The same scale is
 * printed in the booklet, so that it may also be worked out by hand. While the loan is running the
 * score is provisional: only what has already fallen due is judged.
 */
class LoanScore
{
    /** Criterion => highest number of points. */
    public const POINTS = ['punctual' => 40, 'delay' => 20, 'end' => 20, 'penalty' => 10, 'repaid' => 10];

    /** Lowest score of each grade. */
    public const GRADES = ['A' => 85, 'B' => 70, 'C' => 50, 'D' => 0];

    /** @return array{final: bool, score: int, grade: string, points: array<string, int>, due: int, on_time: int, longest: int, days_after_end: int, penalties: float, unpaid_penalties: float, paid: float, total: float}|null null: nothing fell due yet */
    public static function of(LoanApplication $loan): ?array
    {
        $installments = $loan->repayments->sortBy('installment_number')->values()->each(fn ($one) => $one->setRelation('loanApplication', $loan));
        $finished = $installments->isNotEmpty() && $installments->every(fn ($one) => $one->status === 'paid');
        $due = $installments->filter(fn ($one) => $one->status === 'paid' || $one->due_date < today());
        if ($due->isEmpty() || ! in_array($loan->status, ['disbursed', 'defaulted', 'completed'], true)) {
            return null;
        }

        $late = fn ($one) => max(0, (int) $one->due_date->copy()->startOfDay()->diffInDays(($one->status === 'paid' ? $one->paid_date ?? $one->due_date : today())->copy()->startOfDay(), false));
        $onTime = $due->filter(fn ($one) => $late($one) === 0)->count();
        $longest = $due->max($late);
        $share = $onTime / $due->count();
        $end = $finished ? max(0, (int) $installments->max('due_date')->copy()->startOfDay()->diffInDays($installments->max(fn ($one) => $one->paid_date ?? $one->due_date)->copy()->startOfDay(), false)) : 0;
        $penalties = round($installments->sum('charged_penalty'), 2);
        $unpaid = round($installments->sum('unpaid_penalty'), 2);

        $points = [
            'punctual' => match (true) { $share >= .95 => 40, $share >= .8 => 30, $share >= .6 => 20, $share >= .4 => 10, default => 0 },
            'delay' => match (true) { $longest === 0 => 20, $longest <= 3 => 15, $longest <= 7 => 10, $longest <= 15 => 5, default => 0 },
            'end' => match (true) { $end === 0 => 20, $end <= 7 => 10, default => 0 },
            'penalty' => match (true) { $penalties <= 0 => 10, $unpaid <= 0 => 5, default => 0 },
            'repaid' => 10,
        ];
        if (! $finished) {
            unset($points['end'], $points['repaid']);
            // The last day is over and money is still missing: that is judged already
            if ($installments->max('due_date') < today()) {
                $points += ['end' => today()->diffInDays($installments->max('due_date'), true) <= 7 ? 10 : 0, 'repaid' => 0];
                $end = (int) $installments->max('due_date')->copy()->startOfDay()->diffInDays(today());
            }
        }
        $score = (int) round(array_sum($points) / array_sum(array_intersect_key(self::POINTS, $points)) * 100);

        return [
            'final' => $finished, 'score' => $score, 'grade' => collect(self::GRADES)->search(fn (int $lowest) => $score >= $lowest), 'points' => $points,
            'due' => $due->count(), 'on_time' => $onTime, 'longest' => $longest, 'days_after_end' => $end, 'penalties' => $penalties, 'unpaid_penalties' => $unpaid,
            'paid' => round($installments->sum('amount_paid'), 2), 'total' => round($installments->sum(fn ($one) => (float) $one->effective_amount_due), 2),
        ];
    }
}
