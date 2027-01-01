<?php

namespace App\Services\WhatsApp;

use App\Models\Sacco;
use App\Models\User;
use App\Services\DailyActivity;

/** Every evening, the consolidated activity of the SACCO for its boss, also on a day without any. */
class EveningReports
{
    public function __construct(private MorningReports $reports, private DailyActivity $activity) {}

    /** @return int messages written */
    public function write(): int
    {
        if (! Gateway::enabled()) {
            return 0;
        }

        return Sacco::where('status', 'active')->orderBy('id')->get()->sum(function (Sacco $sacco) {
            $bosses = User::role('boss')->with('sacco')->where('sacco_id', $sacco->id)->where('status', 'active')->whereNotNull('phone_number')->orderBy('id')->get();
            if ($bosses->isEmpty()) {
                return 0;
            }
            $blocks = $this->blocks($sacco);

            return $bosses->sum(fn (User $boss) => $this->reports->send($boss, 'evening:boss', fn () => $blocks));
        });
    }

    /** The same figures at this moment, for a boss who writes RAPPORT. */
    public function now(User $boss): string
    {
        $title = $this->text('wa_report_now', ['sacco' => $boss->sacco->name, 'date' => now()->format('d/m/Y'), 'time' => now()->format('H:i')]);

        return mb_strimwidth(implode("\n\n", [$title, ...array_slice($this->blocks($boss->sacco), 1)]), 0, 8000, '…');
    }

    /** @return string[] the title first */
    private function blocks(Sacco $sacco): array
    {
        $day = $this->activity->of($sacco, today());
        $money = Notifier::money(...);
        $list = fn (string $title, $lines) => $this->text($title) . "\n" . $lines->implode("\n");

        $blocks = [
            $this->text('wa_evening', ['sacco' => $sacco->name, 'date' => today()->format('d/m/Y')]),
            $this->text('wa_evening_in', [
                'deposits' => $money($day['money']['deposits']['amount']), 'deposits_count' => $day['money']['deposits']['count'],
                'repayments' => $money($day['money']['repayments']['amount']), 'repayments_count' => $day['money']['repayments']['count'],
                'cards' => $money($day['money']['cards']['amount']), 'cards_count' => $day['money']['cards']['count'],
                'total' => $money($day['in']),
            ]),
            $this->text('wa_evening_out', [
                'withdrawals' => $money($day['money']['withdrawals']['amount']), 'withdrawals_count' => $day['money']['withdrawals']['count'],
                'disbursements' => $money($day['money']['disbursements']['amount']), 'disbursements_count' => $day['money']['disbursements']['count'],
                'total' => $money($day['out']),
            ]),
            $this->text('wa_evening_net', ['net' => $money($day['net'])])
                . ($day['unapproved']['count'] ? "\n" . $this->text('wa_evening_unapproved', ['count' => $day['unapproved']['count'], 'amount' => $money($day['unapproved']['amount'])]) : '')
                . ($day['other_days']['count'] ? "\n" . $this->text('wa_evening_other_days', ['count' => $day['other_days']['count'], 'amount' => $money($day['other_days']['amount'])]) : ''),
        ];
        if ($day['agents']->isNotEmpty()) {
            $blocks[] = $list('wa_evening_agents', $day['agents']->map(fn ($agent) => $this->text('wa_evening_agent', ['name' => $agent['name'], 'amount' => $money($agent['amount']), 'count' => $agent['count']])));
        }
        if ($day['zones']->isNotEmpty()) {
            $blocks[] = $list('wa_evening_zones', $day['zones']->map(fn ($zone) => $this->text('wa_evening_zone', ['zone' => $zone['name'] ?: $this->text('wa_no_zone'), 'collected' => $money($zone['collected']), 'left' => $money($zone['left'])])));
        }
        $blocks[] = $this->text('wa_evening_loans', ['requested' => $day['requested'], 'approved' => $day['approved'], 'rejected' => $day['rejected'], 'members' => $day['new_members']]);
        $blocks[] = $this->text('wa_evening_now', ['members' => $day['members'], 'savings' => $money($day['savings']), 'credit' => $money($day['credit']),
            'late' => $day['late'], 'to_collect' => $money($day['to_collect']), 'penalties' => $money($day['penalties'])]);
        $blocks[] = $this->text('wa_evening_waiting', ['savings' => $day['waiting_savings'], 'loans' => $day['waiting_loans'], 'members' => $day['waiting_members']]);

        return $blocks;
    }

    private function text(string $key, array $values = []): string
    {
        return __($key, $values, Notifier::LOCALE);
    }
}
