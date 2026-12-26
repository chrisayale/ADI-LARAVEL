<?php

namespace App\Services\WhatsApp;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\Zone;
use Illuminate\Support\Collection;

/**
 * The work of the day, sent every morning: to each collector the members to visit in the
 * collector's own zones, to the treasurers the situation of every zone and member.
 */
class MorningReports
{
    private const PART = 3200; // characters; a longer report is sent in several messages

    public function __construct(private Notifier $notifier) {}

    /** @return int messages written */
    public function write(): int
    {
        if (! Gateway::enabled()) {
            return 0;
        }

        return Sacco::where('status', 'active')->orderBy('id')->get()->sum(function (Sacco $sacco) {
            $staff = fn (string $role) => User::role($role)->with('sacco')->where('sacco_id', $sacco->id)->where('status', 'active')
                ->whereNotNull('phone_number')->orderBy('id')->get();
            [$collectors, $treasurers] = [$staff('collector'), $staff('treasurer')];
            if ($collectors->isEmpty() && $treasurers->isEmpty()) {
                return 0;
            }

            $zones = Zone::allSaccos()->with('collectors')->where('sacco_id', $sacco->id)->orderBy('name')->get();
            $rows = $this->rows($sacco);

            return $collectors->sum(fn (User $collector) => $this->send($collector, 'morning:collector', fn () => $this->forCollector($collector, $zones, $rows)))
                + $treasurers->sum(fn (User $treasurer) => $this->send($treasurer, 'morning:treasurer', fn () => $this->forTreasurer($zones, $rows)));
        });
    }

    /** The figures of every active member, computed like the collector's page. */
    public function rows(Sacco $sacco): Collection
    {
        $members = User::role('member')->where('sacco_id', $sacco->id)->where('status', 'active')->orderBy('name')->orderBy('id')->get();
        $loans = LoanApplication::allSaccos()->with('repayments')->where('sacco_id', $sacco->id)->collectable(LoanApplication::RUNNING)->get()->groupBy('user_id');
        $savings = SavingsTransaction::allSaccos()->approved()->whereIn('user_id', User::where('sacco_id', $sacco->id)->select('id'))
            ->selectRaw("user_id, sum(case when transaction_type = 'deposit' then amount else -amount end) as balance")->groupBy('user_id')->pluck('balance', 'user_id');

        return $members->map(function (User $member) use ($loans, $savings) {
            $row = ['member' => $member, 'zone' => $member->zone_id, 'due' => 0.0, 'penalties' => 0.0, 'days' => 0, 'left' => 0.0, 'savings' => (float) ($savings[$member->id] ?? 0)];

            foreach ($loans->get($member->id, []) as $loan) {
                $summary = $loan->collectionSummary();
                $row['penalties'] += $summary['penalties'];
                $row['left'] += $summary['total'];

                $due = $loan->repayments->whereIn('status', ['pending', 'partial'])
                    ->filter(fn (LoanRepayment $repayment) => $repayment->principal_balance > 0 && $repayment->due_date->lte(today()));
                $row['due'] += $due->sum('principal_balance');
                if ($due->isNotEmpty()) {
                    $row['days'] = max($row['days'], (int) round($due->min('due_date')->copy()->startOfDay()->diffInDays(today())));
                }
            }

            return $row + ['collect' => round($row['due'] + $row['penalties'], 2)];
        });
    }

    /** @return string[] blocks of text that are never cut */
    private function forCollector(User $collector, Collection $zones, Collection $rows): array
    {
        $own = $zones->filter(fn (Zone $zone) => $zone->collectors->contains('id', $collector->id));
        $rows = $rows->whereIn('zone', $own->modelKeys())->where('collect', '>', 0);
        $blocks = [$this->text('wa_collect', [
            'date' => today()->format('d/m/Y'),
            'zones' => $own->pluck('name')->implode(', ') ?: '-',
            'count' => $rows->count(),
            'total' => Notifier::money($rows->sum('collect')),
            'penalties' => Notifier::money($rows->sum('penalties')),
        ])];
        if ($rows->isEmpty()) {
            return [$this->text($own->isEmpty() ? 'wa_collect_no_zone' : 'wa_collect_nothing', ['date' => today()->format('d/m/Y'), 'zones' => $own->pluck('name')->implode(', ')])];
        }

        $number = 0;
        foreach ($own as $zone) {
            // The longest delays first
            foreach ($rows->where('zone', $zone->id)->sortBy([['days', 'desc'], ['collect', 'desc']])->values() as $i => $row) {
                $blocks[] = ($i === 0 ? $this->text('wa_zone', ['zone' => $zone->name]) . "\n" : '') . $this->text('wa_collect_member', [
                    'n' => ++$number,
                    'name' => $row['member']->name,
                    'member_number' => $row['member']->membership_number ?? '-',
                    'phone' => $row['member']->phone_number ?: '-',
                ] + $this->amounts($row));
            }
        }

        return $blocks;
    }

    /** @return string[] */
    private function forTreasurer(Collection $zones, Collection $rows): array
    {
        $totals = fn (Collection $rows) => [
            'members' => $rows->count(),
            'count' => $rows->where('collect', '>', 0)->count(),
            'total' => Notifier::money($rows->sum('collect')),
            'penalties' => Notifier::money($rows->sum('penalties')),
            'left' => Notifier::money($rows->sum('left')),
            'savings' => Notifier::money($rows->sum('savings')),
        ];
        $blocks = [$this->text('wa_situation', ['date' => today()->format('d/m/Y')]) . "\n" . $this->text('wa_situation_totals', $totals($rows))];

        $groups = $zones->map(fn (Zone $zone) => [$zone->name, $zone->collectors->pluck('name')->implode(', ') ?: '-', $rows->where('zone', $zone->id)]);
        $outside = $rows->whereNotIn('zone', $zones->modelKeys());
        if ($outside->isNotEmpty()) {
            $groups->push([$this->text('wa_no_zone'), '-', $outside]);
        }

        foreach ($groups as [$name, $collectors, $group]) {
            $blocks[] = $this->text('wa_zone', ['zone' => $name]) . "\n" . $this->text('wa_situation_collectors', ['collectors' => $collectors]) . "\n" . $this->text('wa_situation_totals', $totals($group));
            foreach ($group->sortBy([['days', 'desc'], ['collect', 'desc']]) as $row) {
                $blocks[] = $this->text('wa_situation_member', ['name' => $row['member']->name, 'member_number' => $row['member']->membership_number ?? '-'] + $this->amounts($row));
            }
        }

        return $blocks;
    }

    private function amounts(array $row): array
    {
        return ['days' => $row['days']] + array_map(Notifier::money(...), array_intersect_key($row, array_flip(['due', 'penalties', 'collect', 'left', 'savings'])));
    }

    /** Once a day at most for each kind of report. */
    public function send(User $user, string $kind, \Closure $blocks): int
    {
        $event = "{$kind}:{$user->id}:" . today()->toDateString();
        // Started again the same day, with figures that changed: the report is not sent twice
        if (WhatsAppMessage::where('event_key', "{$event}:1")->exists()) {
            return 0;
        }

        $parts = [''];
        foreach ($blocks() as $block) {
            $last = array_key_last($parts);
            if ($parts[$last] !== '' && mb_strlen("{$parts[$last]}\n\n{$block}") > self::PART) {
                $parts[++$last] = '';
            }
            $parts[$last] .= ($parts[$last] === '' ? '' : "\n\n") . $block;
        }

        $sent = 0;
        foreach ($parts as $i => $part) {
            $number = $i + 1;
            $sent += (int) $this->notifier->queue($user, "{$event}:{$number}", (count($parts) > 1 ? "({$number}/" . count($parts) . ")\n" : '') . $part);
        }

        return $sent;
    }

    private function text(string $key, array $values = []): string
    {
        return __($key, $values, Notifier::LOCALE);
    }
}
