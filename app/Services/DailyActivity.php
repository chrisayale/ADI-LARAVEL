<?php

namespace App\Services;

use App\Models\LoanApplication;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use App\Services\WhatsApp\MorningReports;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** What happened in a SACCO on one day, for its boss: the same figures on the site and on WhatsApp. */
class DailyActivity
{
    public function __construct(private MorningReports $reports) {}

    public function of(Sacco $sacco, CarbonInterface $day): array
    {
        $allSavings = fn () => SavingsTransaction::allSaccos()->where('sacco_id', $sacco->id)->whereIn('status', ['approved', 'pending']);
        $allPayments = fn () => PaymentTransaction::allSaccos()->where('sacco_id', $sacco->id)->completed()
            ->whereIn('payment_type', ['loan_repayment', ...PaymentTransaction::FEES, 'loan_disbursement']);
        // The day the money moved, like the other pages, and not the day it was typed
        $savings = $allSavings()->with(['user', 'recorder'])->whereDate('transaction_date', $day)->get();
        $payments = $allPayments()->with(['user', 'recorder'])->whereDate('payment_date', $day)->get();
        // Typed on this day for another one: the report of that other day may be gone already
        $moved = $allSavings()->whereDate('created_at', $day)->whereDate('transaction_date', '!=', $day)->get(['amount'])->toBase()
            ->concat($allPayments()->whereDate('created_at', $day)->whereDate('payment_date', '!=', $day)->get(['amount']));

        $lines = [
            'deposits' => $savings->where('transaction_type', 'deposit'),
            'repayments' => $payments->where('payment_type', 'loan_repayment'),
            'cards' => $payments->whereIn('payment_type', PaymentTransaction::FEES),
            'withdrawals' => $savings->where('transaction_type', 'withdrawal'),
            'disbursements' => $payments->where('payment_type', 'loan_disbursement'),
        ];
        $sum = fn (Collection $items) => round((float) $items->sum('amount'), 2);
        // concat, not merge: a saving and a payment may have the same id
        $received = $lines['deposits']->toBase()->concat($lines['repayments'])->concat($lines['cards']);
        $in = $sum($received);
        $out = $sum($lines['withdrawals']) + $sum($lines['disbursements']);

        $loans = fn () => LoanApplication::allSaccos()->where('sacco_id', $sacco->id);
        $members = fn () => User::role('member')->where('sacco_id', $sacco->id);

        return [
            'day' => $day,
            'money' => array_map(fn (Collection $items) => ['count' => $items->count(), 'amount' => $sum($items)], $lines),
            'in' => $in,
            'out' => $out,
            'net' => round($in - $out, 2),
            'unapproved' => ['count' => $savings->where('status', 'pending')->count(), 'amount' => $sum($savings->where('status', 'pending'))],
            'other_days' => ['count' => $moved->count(), 'amount' => $sum($moved)],
            'agents' => $received->groupBy('recorded_by')->map(fn (Collection $items) => ['name' => $items->first()->recorder?->name ?? '-', 'count' => $items->count(), 'amount' => $sum($items)])
                ->sortByDesc('amount')->values(),
            'requested' => $loans()->whereDate('created_at', $day)->count(),
            'approved' => $loans()->whereDate('approved_at', $day)->count(),
            'rejected' => $loans()->whereDate('rejected_at', $day)->count(),
            'new_members' => $members()->whereDate('created_at', $day)->count(),
            'zones' => $this->zones($sacco, $received),
        ] + $this->now($sacco);
    }

    /** Collected on the day, and what is left to collect now. */
    private function zones(Sacco $sacco, Collection $received): Collection
    {
        $rows = $this->rows($sacco);
        $zones = Zone::allSaccos()->where('sacco_id', $sacco->id)->orderBy('name')->get();
        $line = fn (string $name, Collection $members, Collection $items) => [
            'name' => $name, 'members' => $members->count(), 'collected' => round((float) $items->sum('amount'), 2), 'left' => $members->sum('collect'),
        ];

        $list = $zones->map(fn (Zone $zone) => $line($zone->name, $rows->where('zone', $zone->id), $received->filter(fn ($item) => $item->user?->zone_id === $zone->id)))->toBase();
        $known = $zones->modelKeys();
        $outside = $line('', $rows->whereNotIn('zone', $known), $received->reject(fn ($item) => in_array($item->user?->zone_id, $known, true)));

        return $outside['members'] || $outside['collected'] > 0 ? $list->push($outside) : $list;
    }

    /** The situation at this moment, whatever the day. */
    private function now(Sacco $sacco): array
    {
        $rows = $this->rows($sacco);

        return [
            'members' => $rows->count(),
            'savings' => $rows->sum('savings'),
            'credit' => $rows->sum('left'),
            'to_collect' => $rows->sum('collect'),
            'penalties' => $rows->sum('penalties'),
            'late' => $rows->where('days', '>', 0)->count(),
            'waiting_savings' => SavingsTransaction::allSaccos()->where('sacco_id', $sacco->id)->pending()->count(),
            'waiting_loans' => LoanApplication::allSaccos()->where('sacco_id', $sacco->id)->whereIn('status', ['pending', 'under_verification', 'verified'])->count(),
            'waiting_members' => User::where('sacco_id', $sacco->id)->where('status', 'pending')->whereNotNull('requested_from')->whereDoesntHave('roles')->count(),
        ];
    }

    private array $rows = [];

    private function rows(Sacco $sacco): Collection
    {
        return $this->rows[$sacco->id] ??= $this->reports->rows($sacco);
    }
}
