<?php

namespace App\Http\Controllers\Collector\Concerns;

use App\Http\Controllers\Concerns\CountsDebt;
use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Support\Collection;

/** What a collector may see: the active members of the zones entrusted to this person, and their loans. */
trait OwnMembers
{
    use CountsDebt;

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

    /** Members with money to collect, the oldest unpaid installment first. */
    private function clients(): Collection
    {
        return $this->loansToCollect()->groupBy('user_id')
            ->map(fn ($loans) => (object) (['member' => $loans->first()->user] + $this->owed($loans)))
            ->filter(fn ($client) => $client->total > 0)
            ->sortBy(fn ($client) => $client->next?->toDateString() . $client->member->name)->values();
    }
}
