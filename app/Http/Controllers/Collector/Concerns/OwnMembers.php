<?php

namespace App\Http\Controllers\Collector\Concerns;

use App\Models\LoanApplication;
use App\Models\User;
use App\Services\LoanPenaltyService;
use Illuminate\Support\Collection;

/** What a collector may see: the active members of the zones entrusted to this person, and their loans. */
trait OwnMembers
{
    private function getCollectorZoneIds()
    {
        return auth()->user()->zones()->pluck('zones.id');
    }

    /** No zone, no member. */
    private function ownMembers()
    {
        return User::inCurrentSacco()->where('status', 'active')->whereIn('zone_id', $this->getCollectorZoneIds())
            ->whereHas('roles', fn ($roles) => $roles->where('name', 'member'));
    }

    /** Loans with money left to collect, every installment and today's penalties included (nothing is saved). */
    private function loansToCollect(?int $memberId = null): Collection
    {
        return LoanApplication::whereIn('user_id', $memberId ? [$memberId] : $this->ownMembers()->select('users.id'))
            ->collectable(LoanApplication::RUNNING)
            ->with(['user.zone', 'repayments' => fn ($repayments) => $repayments->orderBy('due_date')->orderBy('installment_number')])
            ->oldest('id')->get()->each(fn ($loan) => $this->withPenalties($loan));
    }

    private function withPenalties(LoanApplication $loan): LoanApplication
    {
        LoanPenaltyService::applyCurrentPenalties($loan);
        // Lend the loan to its installments: their amounts depend on it
        $loan->repayments->each(fn ($repayment) => $repayment->setRelation('loanApplication', $loan));

        return $loan;
    }

    /** Members with money to collect, the oldest unpaid installment first. */
    private function clients(): Collection
    {
        return $this->loansToCollect()->groupBy('user_id')
            ->map(fn ($loans) => (object) (['member' => $loans->first()->user] + $this->owed($loans)))
            ->filter(fn ($client) => $client->total > 0)
            ->sortBy(fn ($client) => $client->next?->toDateString() . $client->member->name)->values();
    }

    /**
     * What these loans still owe today: "due" is everything to pay today, late amounts and penalties included.
     *
     * @return array{paid: float, remaining: float, penalties: float, total: float, due: float, late_days: int, next: ?\Carbon\Carbon}
     */
    private function owed(Collection $loans): array
    {
        $sums = $loans->map->collectionSummary();
        $unpaid = $loans->flatMap->repayments->filter(fn ($repayment) => $repayment->collectable_amount > 0);
        $late = $unpaid->filter->is_overdue->min('due_date');

        return collect(['paid', 'remaining', 'penalties', 'total'])->mapWithKeys(fn ($key) => [$key => (float) $sums->sum($key)])->all() + [
            'due' => (float) $unpaid->filter(fn ($repayment) => $repayment->due_date <= today())->sum('collectable_amount'),
            'late_days' => $late ? (int) round($late->copy()->startOfDay()->diffInDays(today())) : 0,
            'next' => $unpaid->min('due_date'),
        ];
    }
}
