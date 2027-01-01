<?php

namespace App\Services\WhatsApp;

use App\Models\LoanApplication;
use App\Models\User;

/** The loans of the FC at this moment, for the person who writes SITUATION. The requests to check are for treasurers. */
class LoanSituation
{
    private const MAX = 7000; // characters; the loans that do not fit are counted

    public function now(User $treasurer): string
    {
        $money = Notifier::money(...);
        $of = fn () => LoanApplication::allSaccos()->with('user')->where('sacco_id', $treasurer->sacco_id);

        $loans = $of()->with('repayments')->collectable(LoanApplication::RUNNING)->orderBy('id')->get()->map(function (LoanApplication $loan) {
            $open = $loan->repayments->whereIn('status', ['pending', 'partial'])->filter(fn ($repayment) => $repayment->principal_balance > 0)->sortBy('due_date');
            $late = $open->filter(fn ($repayment) => $repayment->due_date->lt(today()));

            return ['loan' => $loan, 'sum' => $loan->collectionSummary(), 'count' => $late->count(), 'late' => $late->sum('principal_balance'),
                'since' => $late->first()?->due_date, 'next' => $open->first(fn ($repayment) => $repayment->due_date->gte(today()))];
        })->sortBy(fn (array $row) => $row['since']?->timestamp ?? PHP_INT_MAX)->values(); // the longest delays first
        $toCheck = $of()->where('treasurer_id', $treasurer->id)->where('status', 'under_verification')->orderBy('id')->get();

        $answer = $this->text('head', [
            'sacco' => $treasurer->sacco->name, 'date' => now()->format('d/m/Y'), 'time' => now()->format('H:i'),
            'count' => $loans->count(),
            'paid' => $money($loans->sum('sum.paid')),
            'left' => $money($loans->sum('sum.total')),
            'late' => $money($loans->sum('late')),
            'penalties' => $money($loans->sum('sum.penalties')),
        ]);
        $answer .= ! $treasurer->hasRole('treasurer') ? '' : "\n\n" . ($toCheck->isEmpty() ? $this->text('nothing_to_check') : $this->text('to_check', ['count' => $toCheck->count()]) . "\n"
            . $toCheck->take(10)->map(fn (LoanApplication $loan) => "- {$loan->user?->name} ({$loan->application_number}) : {$money($loan->amount_applied)}")->implode("\n")
            . "\n" . route('treasurer.verifications.pending'));

        foreach ($loans as $i => $row) {
            $block = $this->text('loan', [
                'n' => $i + 1, 'name' => $row['loan']->user?->name ?? '-', 'number' => $row['loan']->application_number,
                'paid' => $money($row['sum']['paid']), 'left' => $money($row['sum']['total']),
            ]);
            $block .= $row['count'] ? "\n" . $this->text('late', ['count' => $row['count'], 'amount' => $money($row['late']), 'date' => $row['since']->format('d/m/Y')]) : '';
            $block .= $row['sum']['penalties'] > 0 ? "\n" . $this->text('penalties', ['amount' => $money($row['sum']['penalties'])]) : '';
            $block .= $row['next'] ? "\n" . $this->text('next', ['date' => $row['next']->due_date->format('d/m/Y'), 'amount' => $money($row['next']->principal_balance)]) : '';
            if (mb_strlen($answer . $block) > self::MAX) {
                return $answer . "\n\n" . $this->text('more', ['count' => $loans->count() - $i, 'url' => route('login')]);
            }
            $answer .= "\n\n{$block}";
        }

        return $answer;
    }

    private function text(string $key, array $values = []): string
    {
        return __("wa_loans_{$key}", $values, Notifier::LOCALE);
    }
}
