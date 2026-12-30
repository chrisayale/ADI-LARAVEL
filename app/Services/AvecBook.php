<?php

namespace App\Services;

use App\Exceptions\GroupRuleException as Rule;
use App\Models\AvecCycle;
use App\Models\AvecEntry;
use App\Models\AvecLoan;
use App\Models\AvecMeeting;
use App\Models\AvecMember;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The register of an AVEC, with the rules of the training guide 2.1.6 for the DRC.
 * Money only moves during an open meeting, in one of two bags: the credit fund and the social fund.
 */
class AvecBook
{
    private const STARTUP_SHARES = 10000; // first meeting after a share-out: any amount may be put back

    public function __construct(private ?int $by = null)
    {
        $this->by ??= auth()->id();
    }

    /** @param int[] $userIds in the order of the member numbers */
    public function open(array $data, array $userIds, ?AvecCycle $previous = null): AvecCycle
    {
        return DB::transaction(function () use ($data, $userIds, $previous) {
            $carried = [];
            if ($previous) {
                $previous = AvecCycle::whereKey($previous->id)->lockForUpdate()->firstOrFail();
                Rule::unless(! $previous->isOpen() && ! $previous->next()->exists(), 'av_e_next');
                Rule::unless($previous->currency === $data['currency'], 'av_e_currency', ['currency' => $previous->currency]);
                $carried = ['credit' => $previous->balance('credit'), 'social' => $previous->balance('social')];
            }
            $cycle = AvecCycle::create($data + ['previous_cycle_id' => $previous?->id, 'number' => ($previous?->number ?? 0) + 1, 'created_by' => $this->by]);
            foreach (array_values($userIds) as $i => $userId) {
                $cycle->members()->create(['user_id' => $userId, 'number' => $i + 1]);
            }
            foreach (array_filter($carried) as $fund => $amount) {
                $this->write($previous, null, 'carried', $fund, -$amount);
                $this->write($cycle, null, 'carried', $fund, $amount);
            }

            return $cycle;
        });
    }

    public function addMember(AvecCycle $cycle, User $user): AvecMember
    {
        return $this->locked($cycle, function (AvecCycle $cycle) use ($user) {
            Rule::unless(! $cycle->members()->where('user_id', $user->id)->exists(), 'av_e_member_twice');
            Rule::unless(! $cycle->meetings()->whereNotNull('closed_at')->exists(), 'av_e_join');

            return $cycle->members()->create(['user_id' => $user->id, 'number' => (int) $cycle->members()->max('number') + 1]);
        });
    }

    /** @param array<int, ?string> $roles member id => role */
    public function setRoles(AvecCycle $cycle, array $roles): void
    {
        $this->locked($cycle, function (AvecCycle $cycle) use ($roles) {
            foreach (array_count_values(array_filter($roles)) as $role => $count) {
                Rule::unless($count <= AvecMember::ROLES[$role], 'av_e_role', ['role' => __("av_role_{$role}"), 'count' => AvecMember::ROLES[$role]]);
            }
            foreach ($cycle->members()->whereNull('left_on')->get() as $member) {
                $member->update(['role' => $roles[$member->id] ?? null]);
            }
        });
    }

    public function startMeeting(AvecCycle $cycle, \DateTimeInterface $day): AvecMeeting
    {
        return $this->locked($cycle, function (AvecCycle $cycle) use ($day) {
            Rule::unless(! $cycle->openMeeting(), 'av_e_meeting_open');
            $last = $cycle->meetings()->first();
            $from = $last ? $last->held_on->copy()->addDay() : $cycle->starts_on;
            Rule::unless($day >= $from, 'av_e_meeting_date', ['date' => $from->format('d/m/Y')]);
            $meeting = $cycle->meetings()->create(['number' => ($last?->number ?? 0) + 1, 'held_on' => $day]);
            $this->addLateFees($cycle, $meeting->held_on);

            return $meeting;
        });
    }

    /**
     * Roll call, contributions to the social fund and shares, saved as often as needed until the meeting is closed.
     *
     * @param array<int, array{presence: string, social: int, shares: int}> $lines member id => line
     */
    public function saveSheet(AvecMeeting $meeting, array $lines): void
    {
        $this->during($meeting, function (AvecCycle $cycle, AvecMeeting $meeting) use ($lines) {
            $max = $meeting->number === 1 && $cycle->previous_cycle_id ? self::STARTUP_SHARES : $cycle->max_shares;
            $attendance = $meeting->attendance ?? [];
            $members = $cycle->members()->whereNull('left_on')->with('user')->get();
            // Someone who left during this meeting keeps their lines
            $meeting->entries()->whereIn('type', ['shares', 'social'])->whereIn('avec_member_id', $members->modelKeys())->delete();
            foreach ($members as $member) {
                $line = $lines[$member->id] ?? ['presence' => 'absent', 'social' => 0, 'shares' => 0];
                $attendance[$member->id] = $line['presence'];
                $name = ['name' => $member->user->name];

                Rule::unless($line['shares'] <= $max, 'av_e_max_shares', $name + ['max' => $max]);
                Rule::unless(! $line['shares'] || ! $meeting->entries()->where('avec_member_id', $member->id)->where('type', 'withdrawal')->exists(), 'av_e_buy_or_withdraw', $name);
                if ($line['shares']) {
                    $this->write($cycle, $meeting, 'shares', 'credit', $line['shares'] * $cycle->share_price, $member, ['shares' => $line['shares']]);
                }
                if ($line['social'] && $cycle->social_contribution > 0) {
                    Rule::unless($line['social'] <= $member->socialArrears() + 1, 'av_e_social', $name);
                    $this->write($cycle, $meeting, 'social', 'social', $line['social'] * $cycle->social_contribution, $member);
                }
            }
            $meeting->update(['attendance' => $attendance]);

            // Fewer shares than before: the loans of this meeting must still be allowed
            foreach (AvecLoan::where('avec_meeting_id', $meeting->id)->with('member.user')->get() as $loan) {
                $this->checkLimit($cycle, $loan->member, (float) $loan->amount);
            }
            $this->checkFunds($cycle);
        });
    }

    public function fine(AvecMeeting $meeting, AvecMember $member, float $amount, string $reason): void
    {
        $this->during($meeting, fn ($cycle, $meeting) => $this->write($cycle, $meeting, 'fine', 'credit', $amount, $this->active($member), ['note' => $reason]));
    }

    /** Help from the social fund: a gift, never a loan. */
    public function grant(AvecMeeting $meeting, AvecMember $member, float $amount, string $reason): void
    {
        $this->during($meeting, function ($cycle, $meeting) use ($member, $amount, $reason) {
            $this->write($cycle, $meeting, 'grant', 'social', -$amount, $this->active($member), ['note' => $reason]);
            $this->checkFunds($cycle);
        });
    }

    /** Shares are given back at the price they were bought. */
    public function withdraw(AvecMeeting $meeting, AvecMember $member, int $shares): void
    {
        $this->during($meeting, function ($cycle, $meeting) use ($member, $shares) {
            $this->active($member);
            Rule::unless(! $member->openLoan(), 'av_e_withdraw_loan');
            Rule::unless(! $meeting->entries()->where('avec_member_id', $member->id)->where('type', 'shares')->exists(), 'av_e_buy_or_withdraw', ['name' => $member->user->name]);
            Rule::unless($shares <= $member->shares(), 'av_e_not_enough_shares', ['count' => $member->shares()]);
            $this->write($cycle, $meeting, 'withdrawal', 'credit', -$shares * $cycle->share_price, $member, ['shares' => -$shares]);
            $this->checkFunds($cycle);
        });
    }

    public function lend(AvecMeeting $meeting, AvecMember $member, float $amount, int $months, ?string $purpose): AvecLoan
    {
        return $this->during($meeting, function (AvecCycle $cycle, AvecMeeting $meeting) use ($member, $amount, $months, $purpose) {
            $this->active($member);
            Rule::unless($meeting->number >= $cycle->first_loan_meeting, 'av_e_first_loan', ['number' => $cycle->first_loan_meeting]);
            Rule::unless($months <= $cycle->max_loan_months, 'av_e_months', ['max' => $cycle->max_loan_months]);
            Rule::unless(! $member->openLoan(), 'av_e_one_loan');
            $this->checkLimit($cycle, $member, $amount);
            $due = $meeting->held_on->copy()->addMonthsNoOverflow($months);
            Rule::unless($due <= $cycle->ends_on, 'av_e_after_end', ['date' => $cycle->ends_on->format('d/m/Y')]);

            $loan = $cycle->loans()->create([
                'avec_member_id' => $member->id, 'avec_meeting_id' => $meeting->id, 'amount' => $amount, 'months' => $months, 'purpose' => $purpose,
                'fee' => round($amount * $cycle->monthly_fee / 100 * $months, 2), 'lent_on' => $meeting->held_on, 'due_on' => $due,
            ]);
            $this->write($cycle, $meeting, 'loan', 'credit', -$amount, $member, ['avec_loan_id' => $loan->id, 'note' => $purpose]);
            $this->checkFunds($cycle);

            return $loan;
        });
    }

    public function repay(AvecMeeting $meeting, AvecLoan $loan, float $amount): void
    {
        $this->during($meeting, function ($cycle, AvecMeeting $meeting) use ($loan, $amount) {
            $loan = $cycle->loans()->findOrFail($loan->id);
            Rule::unless(! $loan->closed_on, 'av_e_loan_closed');
            Rule::unless($loan->avec_meeting_id !== $meeting->id, 'av_e_same_meeting');
            $payoff = $loan->payoff($meeting->held_on);
            Rule::unless(round($amount, 2) <= $payoff, 'av_e_too_much', ['amount' => $cycle->money($payoff)]);
            $rebate = $loan->rebateOn($meeting->held_on);
            $this->write($cycle, $meeting, 'repayment', 'credit', $amount, $loan->member, ['avec_loan_id' => $loan->id]);
            if (round($amount, 2) === $payoff) {
                $loan->update(['rebate' => $rebate, 'closed_on' => $meeting->held_on]);
            }
        });
    }

    /** Leaves before the end: the shares at their price, less what is owed. */
    public function leave(AvecMeeting $meeting, AvecMember $member): float
    {
        return $this->during($meeting, function (AvecCycle $cycle, AvecMeeting $meeting) use ($member) {
            $this->active($member);
            $loan = $member->openLoan();
            $debt = $loan ? $loan->payoff($meeting->held_on) : 0.0;
            $social = $member->socialArrears() * $cycle->social_contribution;
            $shares = $member->shares();
            $left = round($shares * $cycle->share_price - $debt - $social, 2);
            Rule::unless($left >= 0, 'av_e_leave_debt', ['amount' => $cycle->money(-$left)]);

            $this->write($cycle, $meeting, 'left', 'credit', -$shares * $cycle->share_price, $member, ['shares' => -$shares]);
            if ($loan) {
                $rebate = $loan->rebateOn($meeting->held_on);
                $this->write($cycle, $meeting, 'offset', 'credit', $debt, $member, ['avec_loan_id' => $loan->id]);
                $loan->update(['rebate' => $rebate, 'closed_on' => $meeting->held_on]);
            }
            if ($social > 0) {
                $this->write($cycle, $meeting, 'offset', 'social', $social, $member);
            }
            $member->update(['left_on' => $meeting->held_on, 'role' => null]);
            $this->checkFunds($cycle);

            return $left;
        });
    }

    public function undo(AvecMeeting $meeting, AvecEntry $entry): void
    {
        $this->during($meeting, function (AvecCycle $cycle, AvecMeeting $meeting) use ($entry) {
            $entry = $meeting->entries()->whereIn('type', AvecEntry::UNDOABLE)->findOrFail($entry->id);
            Rule::unless(! $entry->member?->left_on, 'av_e_has_left');
            if ($entry->type === 'loan') {
                $entry->loan->delete(); // given in this meeting, nothing repaid yet
            } elseif ($entry->type === 'repayment') {
                // Another loan may have been given since
                Rule::unless(! $entry->loan->closed_on || ! $entry->member->openLoan(), 'av_e_one_loan');
                $entry->loan->update(['rebate' => 0, 'closed_on' => null]);
            }
            $entry->delete();
            $this->checkFunds($cycle);
        });
    }

    /** The money is counted in front of everyone. A difference must be explained; it is then written in the register. */
    public function closeMeeting(AvecMeeting $meeting, float $credit, float $social, ?string $note): void
    {
        $this->during($meeting, function (AvecCycle $cycle, AvecMeeting $meeting) use ($credit, $social, $note) {
            Rule::unless($meeting->attendance !== null, 'av_e_no_sheet');
            foreach (['credit' => $credit, 'social' => $social] as $fund => $counted) {
                $difference = round($counted - $cycle->balance($fund), 2);
                if ($difference != 0.0) {
                    Rule::unless(filled($note), 'av_e_difference', ['fund' => __("av_fund_{$fund}"), 'expected' => $cycle->money($cycle->balance($fund)), 'counted' => $cycle->money($counted)]);
                    $this->write($cycle, $meeting, 'difference', $fund, $difference, null, ['note' => $note]);
                }
            }
            $meeting->update(['credit_balance' => $credit, 'social_balance' => $social, 'closed_at' => now(), 'closed_by' => $this->by]);
        });
    }

    /**
     * What everyone receives at the end of the cycle. Debts are first taken from the shares; the fund is then divided by
     * the shares left (three decimals) and each amount is rounded down, so that there is always enough money.
     */
    public function shareOut(AvecCycle $cycle, \DateTimeInterface $day, float $unit = 1, bool $withSocial = false): object
    {
        $price = (float) $cycle->share_price;
        $cash = $fund = $cycle->balance('credit');
        $rows = $cycle->members()->whereNull('left_on')->with('user')->get()->map(function (AvecMember $member) use ($cycle, $price, $withSocial, &$fund) {
            $loan = $member->openLoan();
            $owed = $loan ? $loan->balance() : 0.0;
            $social = $withSocial ? round($member->socialArrears() * $cycle->social_contribution, 2) : 0.0;
            $shares = $member->shares();
            $cancelled = min($shares, (int) ceil(round(($owed + $social) / $price, 6)));
            $covered = round(min($owed + $social, $cancelled * $price), 2);
            $toLoan = min($owed, $covered);
            $toSocial = round($covered - $toLoan, 2);
            // Shares are whole: the end of the last one goes back to the member
            $change = max(0, min(round($cancelled * $price - $covered, 2), round($fund - $toSocial, 2)));
            $fund = round($fund - $toSocial - $change, 2);

            return (object) [
                'member' => $member, 'loan' => $loan, 'shares' => $shares, 'owed' => $owed, 'cancelled' => $cancelled, 'left' => $shares - $cancelled,
                'toLoan' => $toLoan, 'toSocial' => $toSocial, 'lost' => round($owed - $toLoan, 2), 'change' => $change,
            ];
        });
        $shares = $rows->sum('left');
        $value = $shares > 0 ? floor(round(max(0, $fund) / $shares * 1000, 4)) / 1000 : 0.0;
        foreach ($rows as $row) {
            $row->share = floor(round($row->left * $value / $unit, 6)) * $unit;
            $row->total = round($row->share + $row->change, 2);
        }

        return (object) ['cash' => $cash, 'fund' => $fund, 'shares' => $shares, 'value' => $value, 'rows' => $rows, 'paid' => round($rows->sum('total'), 2), 'rest' => round($fund - $rows->sum('share'), 2)];
    }

    /** The share-out as it would be today, late fees included. Nothing is saved. */
    public function preview(AvecCycle $cycle, \DateTimeInterface $day, float $unit, bool $withSocial): object
    {
        DB::beginTransaction();
        try {
            $this->addLateFees($cycle, \Illuminate\Support\Carbon::instance($day));

            return $this->shareOut($cycle, $day, $unit, $withSocial);
        } finally {
            DB::rollBack();
        }
    }

    /** @param string $rest where the small amount left by the rounding goes: "social", or "credit" for the next cycle */
    public function close(AvecCycle $cycle, \DateTimeInterface $day, float $unit, bool $withSocial, string $rest, float $expected): void
    {
        $this->locked($cycle, function (AvecCycle $cycle) use ($day, $unit, $withSocial, $rest, $expected) {
            Rule::unless(! $cycle->openMeeting(), 'av_e_close_meeting');
            $last = $cycle->meetings()->first();
            Rule::unless($last !== null, 'av_e_no_meeting');
            Rule::unless($day >= $last->held_on, 'av_e_meeting_date', ['date' => $last->held_on->format('d/m/Y')]);
            $this->addLateFees($cycle, \Illuminate\Support\Carbon::instance($day));
            $plan = $this->shareOut($cycle, $day, $unit, $withSocial);
            Rule::unless(abs($plan->paid - $expected) < 0.005, 'av_e_changed');
            Rule::unless($plan->fund >= 0, 'av_e_fund_credit');

            foreach ($plan->rows as $row) {
                if ($row->cancelled) {
                    $this->write($cycle, null, 'cancelled', 'credit', -round($row->toLoan + $row->toSocial + $row->change, 2), $row->member, ['shares' => -$row->cancelled]);
                }
                if ($row->loan) {
                    if ($row->toLoan > 0) {
                        $this->write($cycle, null, 'offset', 'credit', $row->toLoan, $row->member, ['avec_loan_id' => $row->loan->id]);
                    }
                    $row->loan->update(['closed_on' => $day, 'lost' => $row->lost]);
                }
                if ($row->toSocial > 0) {
                    $this->write($cycle, null, 'offset', 'social', $row->toSocial, $row->member);
                }
                if ($row->left) {
                    $this->write($cycle, null, 'payout', 'credit', -$row->share, $row->member, ['shares' => -$row->left]);
                }
            }
            if ($rest === 'social' && $plan->rest > 0) {
                $this->write($cycle, null, 'rest', 'credit', -$plan->rest);
                $this->write($cycle, null, 'rest', 'social', $plan->rest);
            }
            $cycle->update(['status' => 'closed', 'share_value' => $plan->value, 'closed_at' => $day]);
        });
    }

    // ---------- the rules

    private function locked(AvecCycle $cycle, \Closure $work)
    {
        return DB::transaction(function () use ($cycle, $work) {
            $cycle = AvecCycle::whereKey($cycle->id)->lockForUpdate()->firstOrFail();
            Rule::unless($cycle->isOpen(), 'av_e_cycle_closed');

            return $work($cycle);
        });
    }

    private function during(AvecMeeting $meeting, \Closure $work)
    {
        return $this->locked($meeting->cycle, function (AvecCycle $cycle) use ($meeting, $work) {
            $meeting = $cycle->meetings()->findOrFail($meeting->id);
            Rule::unless($meeting->closed_at === null, 'av_e_meeting_closed');

            return $work($cycle, $meeting);
        });
    }

    private function active(AvecMember $member): AvecMember
    {
        Rule::unless($member->fresh()->left_on === null, 'av_e_has_left');

        return $member;
    }

    private function checkLimit(AvecCycle $cycle, AvecMember $member, float $amount): void
    {
        $limit = round($member->shares() * $cycle->share_price * $cycle->loan_multiple, 2);
        Rule::unless($amount <= $limit, 'av_e_limit', ['name' => $member->user->name, 'amount' => $cycle->money($limit), 'times' => $cycle->loan_multiple]);
    }

    private function checkFunds(AvecCycle $cycle): void
    {
        foreach (['credit', 'social'] as $fund) {
            Rule::unless($cycle->balance($fund) >= 0, "av_e_fund_{$fund}");
        }
    }

    /** A percentage of what is left, for each month late, even if it has just started. */
    private function addLateFees(AvecCycle $cycle, \Carbon\CarbonInterface $day): void
    {
        foreach ($cycle->loans()->whereNull('closed_on')->get() as $loan) {
            $new = $loan->periodsLate($day) - $loan->late_periods;
            if ($new > 0) {
                $left = max(0, $loan->amount + $loan->fee - $loan->paid());
                $loan->update(['late_periods' => $loan->late_periods + $new, 'late_fees' => round($loan->late_fees + $new * $left * $cycle->late_fee / 100, 2)]);
            }
        }
    }

    private function write(AvecCycle $cycle, ?AvecMeeting $meeting, string $type, string $fund, float $amount, ?AvecMember $member = null, array $more = []): AvecEntry
    {
        return $cycle->entries()->create($more + [
            'avec_meeting_id' => $meeting?->id, 'avec_member_id' => $member?->id, 'type' => $type, 'fund' => $fund, 'amount' => round($amount, 2), 'recorded_by' => $this->by,
        ]);
    }
}
