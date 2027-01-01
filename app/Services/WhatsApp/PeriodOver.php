<?php

namespace App\Services\WhatsApp;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Collection;

/**
 * The day after the last installment of a loan that is not repaid: one message with these loans to
 * the administrators, treasurers and bosses of the FC, and to the collectors for their own zones.
 */
class PeriodOver
{
    private const ROLES = ['admin', 'treasurer', 'boss'];

    private const MAX_LINES = 15;

    public function __construct(private Notifier $notifier) {}

    /** @return int messages written */
    public function write(): int
    {
        if (! Gateway::enabled()) {
            return 0;
        }

        return Sacco::where('status', 'active')->orderBy('id')->get()->sum(function (Sacco $sacco) {
            $loans = LoanApplication::allSaccos()->with(['user', 'repayments'])->where('sacco_id', $sacco->id)
                ->whereIn('status', LoanApplication::RUNNING)->whereDate('maturity_date', today()->subDay())->orderBy('id')->get()
                ->filter(fn (LoanApplication $loan) => $loan->collectionSummary()['total'] > 0)->values();
            if ($loans->isEmpty()) {
                return 0;
            }

            $office = User::where('sacco_id', $sacco->id)->where('status', 'active')->whereNotNull('phone_number')
                ->whereHas('roles', fn ($roles) => $roles->whereIn('name', self::ROLES))->orderBy('id')->get()
                ->unique(fn (User $user) => Gateway::number($user->phone_number) ?? "none:{$user->id}");
            $zones = Zone::allSaccos()->with('collectors')->where('sacco_id', $sacco->id)->whereIn('id', $loans->pluck('user.zone_id')->filter())->get();
            $collectors = $zones->flatMap->collectors->where('status', 'active')->unique('id');

            return $office->sum(fn (User $user) => $this->tell($user, $loans))
                + $collectors->sum(fn (User $collector) => $this->tell($collector, $loans->whereIn('user.zone_id', $zones->filter(fn (Zone $zone) => $zone->collectors->contains('id', $collector->id))->modelKeys())));
        });
    }

    private function tell(User $user, Collection $loans): int
    {
        $text = fn (string $key, array $values = []) => __($key, $values, Notifier::LOCALE);
        $blocks = $loans->take(self::MAX_LINES)->map(function (LoanApplication $loan) use ($text) {
            $sums = $loan->collectionSummary();

            return $text('wa_over_loan', [
                'name' => $loan->user?->name ?? '-', 'number' => $loan->application_number, 'phone' => $loan->user?->phone_number ?: '-',
                'left' => Notifier::money($sums['remaining']), 'penalties' => Notifier::money($sums['penalties']), 'total' => Notifier::money($sums['total']),
            ]);
        })->prepend($text('wa_over', ['count' => $loans->count(), 'date' => today()->subDay()->format('d/m/Y')]));
        if ($loans->count() > self::MAX_LINES) {
            $blocks->push($text('wa_over_more', ['count' => $loans->count() - self::MAX_LINES]));
        }

        return (int) $this->notifier->queue($user, "period-over:{$user->id}:" . today()->toDateString(), $blocks->implode("\n\n"));
    }
}
