<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSacco;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Each round, everyone pays the same amount and one hand receives it all. As many rounds as hands.
 * receiver_pays: whether the member who receives also pays that round (pot of a x n, or a x (n - 1)).
 */
class Tontine extends Model
{
    use BelongsToSacco;

    public const MAX_HANDS = 10;

    public const FREQUENCIES = ['daily', 'weekly', 'biweekly', 'monthly'];

    /** How the order of the rounds was decided. The members see it. The last two are only set by the application. */
    public const DECISIONS = ['agreement', 'organiser', 'criteria', 'draw', 'rotation'];
    public const AUTOMATIC = ['draw', 'rotation'];

    public const PROJECT_KINDS = ['economic', 'social'];
    public const PROJECT_STATES = ['planned', 'started', 'done'];

    protected $attributes = ['receiver_pays' => true, 'needs_project' => false, 'cycle' => 1];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'late_fine' => 'decimal:2', 'starts_on' => 'date', 'receiver_pays' => 'boolean', 'needs_project' => 'boolean'];

    public function sacco()
    {
        return $this->belongsTo(Sacco::class);
    }

    public function members()
    {
        return $this->hasMany(TontineMember::class)->orderBy('position');
    }

    /** @return \Illuminate\Support\Collection<int, TontineMember> in the order of the rounds, with their names */
    public function hands()
    {
        $members = $this->members()->with('user')->get();
        foreach ($members->groupBy('user_id') as $own) {
            foreach ($own->values() as $i => $member) {
                [$member->hand, $member->hands] = [$i + 1, $own->count()];
            }
        }

        return $members;
    }

    public function entries()
    {
        return $this->hasMany(TontineEntry::class);
    }

    public function next()
    {
        return $this->hasOne(self::class, 'previous_id');
    }

    public function pot(int $members): float
    {
        return round(($this->receiver_pays ? $members : $members - 1) * $this->amount, 2);
    }

    /** Does the member of this position pay this round? */
    public function owes(int $position, int $round): bool
    {
        return $this->receiver_pays || $position !== $round;
    }

    public function dateOf(int $round): Carbon
    {
        $start = $this->starts_on->copy();

        return match ($this->frequency) {
            'daily' => $start->addDays($round - 1),
            'weekly' => $start->addWeeks($round - 1),
            'biweekly' => $start->addWeeks(2 * ($round - 1)),
            default => $start->addMonthsNoOverflow($round - 1),
        };
    }

    public function money($amount): string
    {
        return format_amount($amount) . ' ' . $this->currency;
    }

    /** @return \Illuminate\Support\Collection one line per round: who receives, what came in, what was handed over */
    public function rounds()
    {
        $members = $this->hands();
        $sums = $this->entries()->toBase()->selectRaw('round, type, SUM(amount) as total, COUNT(*) as lines')->groupBy('round', 'type')->get()->groupBy('round');

        return $members->values()->map(function (TontineMember $member, int $i) use ($members, $sums) {
            $lines = ($sums[$i + 1] ?? collect())->keyBy('type');
            $collected = round((float) ($lines['payment']->total ?? 0), 2);
            $given = round((float) ($lines['payout']->total ?? 0), 2);

            return (object) [
                'number' => $i + 1, 'date' => $this->dateOf($i + 1), 'member' => $member,
                'payers' => (int) ($lines['payment']->lines ?? 0), 'pot' => $this->pot($members->count()),
                'payable' => $members->count() - ($this->receiver_pays ? 0 : 1),
                'collected' => $collected, 'given' => $given, 'left' => round($collected - $given, 2), 'fines' => (float) ($lines['fine']->total ?? 0),
                'done' => $given >= $this->pot($members->count()),
            ];
        });
    }

    /** @return \Illuminate\Support\Collection by member id: paid, received, rounds paid late, rounds past and still unpaid */
    public function standing()
    {
        $members = $this->hands();
        $entries = $this->entries()->whereIn('type', ['payment', 'payout'])->get(['tontine_member_id', 'round', 'type', 'amount', 'paid_on'])->groupBy('tontine_member_id');
        $dates = $members->isEmpty() ? collect() : collect(range(1, $members->count()))->mapWithKeys(fn (int $round) => [$round => $this->dateOf($round)]);

        return $members->mapWithKeys(function (TontineMember $member) use ($entries, $dates) {
            [$payments, $payouts] = ($entries[$member->id] ?? collect())->partition('type', 'payment');
            $paid = $payments->keyBy('round');
            $overdue = $dates->filter(fn ($date, int $round) => $date < today() && ! $paid->has($round) && $this->owes($member->position, $round))->count();

            return [$member->id => (object) [
                'member' => $member, 'paid' => round((float) $payments->sum('amount'), 2), 'received' => round((float) $payouts->sum('amount'), 2),
                'late' => $payments->filter(fn (TontineEntry $entry) => $entry->paid_on > $dates[$entry->round])->count(),
                'overdue' => $overdue, 'owed' => round($overdue * $this->amount, 2),
            ]];
        });
    }
}
