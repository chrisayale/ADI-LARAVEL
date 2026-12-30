<?php

namespace App\Services;

use App\Exceptions\GroupRuleException as Rule;
use App\Models\Tontine;
use App\Models\TontineEntry;
use App\Models\TontineMember;
use Illuminate\Support\Facades\DB;

/** Contributions and pots of a tontine. The pot handed over is only ever money that was really received. */
class TontineBook
{
    public function __construct(private ?int $by = null)
    {
        $this->by ??= auth()->id();
    }

    /** @param int[] $userIds in the order of the rounds; someone with several hands is there several times */
    public function create(array $data, array $userIds): Tontine
    {
        return DB::transaction(function () use ($data, $userIds) {
            $tontine = Tontine::create($data + ['status' => 'draft', 'created_by' => $this->by]);
            foreach (array_values($userIds) as $i => $userId) {
                $tontine->members()->create(['user_id' => $userId, 'position' => $i + 1]);
            }

            return $tontine;
        });
    }

    /**
     * Saves the order, the newcomers and the projects before the start.
     * Someone the group does not know yet always receives after the others.
     *
     * @param array<int, array{position: int, newcomer: bool, project: ?string, kind: ?string}> $lines by member id
     */
    public function prepare(Tontine $tontine, array $lines, ?string $decidedBy, ?string $then = null): void
    {
        $this->locked($tontine, 'draft', function (Tontine $tontine) use ($lines, $decidedBy, $then) {
            $members = $tontine->members()->with('user')->get();
            if ($then === 'draw') {
                $order = $this->shuffled($members->all());
                $decidedBy = 'draw';
            } else {
                $given = $members->map(fn (TontineMember $member) => (int) ($lines[$member->id]['position'] ?? 0));
                Rule::unless($given->sort()->values()->all() === range(1, $members->count()), 'tn_e_order', ['count' => $members->count()]);
                $order = $members->sortBy(fn (TontineMember $member) => (int) $lines[$member->id]['position'])->all();
            }
            // Being unknown, or having a project, is about the person: one of the hands is enough
            $unknown = $members->filter(fn (TontineMember $member) => (bool) ($lines[$member->id]['newcomer'] ?? false))->pluck('user_id');
            [$newcomers, $known] = collect($order)->partition(fn (TontineMember $member) => $unknown->contains($member->user_id));
            $order = $known->concat($newcomers)->values();
            // The members are told the order was drawn or rotated only if nobody touched it since
            Rule::unless($then === 'draw' || ! in_array($decidedBy, Tontine::AUTOMATIC, true)
                || ($decidedBy === $tontine->decided_by && $order->pluck('id')->all() === $members->pluck('id')->all()), 'tn_e_by_hand');

            foreach ($order as $i => $member) {
                $line = $lines[$member->id] ?? [];
                $project = trim((string) ($line['project'] ?? '')) ?: null;
                $member->update(['position' => $i + 1, 'newcomer' => $unknown->contains($member->user_id), 'project' => $project, 'project_kind' => $project ? ($line['kind'] ?? 'economic') : null]);
            }
            $tontine->update(['decided_by' => $decidedBy]);

            if ($then === 'start') {
                Rule::unless($members->unique('user_id')->count() >= 2, 'tn_e_two');
                Rule::unless($decidedBy !== null, 'tn_e_decided');
                $without = $order->groupBy('user_id')->reject(fn ($own) => $own->contains(fn (TontineMember $member) => $member->project !== null))->map->first();
                Rule::unless(! $tontine->needs_project || $without->isEmpty(), 'tn_e_project', ['names' => $without->pluck('user.name')->implode(', ')]);
                $tontine->update(['status' => 'running']);
            }
        });
    }

    /** Before the start. Whoever joins a group that already ran a cycle is a newcomer. @param int[] $userIds once per hand */
    public function setMembers(Tontine $tontine, array $userIds): void
    {
        $this->locked($tontine, 'draft', function (Tontine $tontine) use ($userIds) {
            $before = $tontine->members()->get();
            $wanted = array_count_values($userIds);
            $kept = $seen = [];
            $changed = false;
            foreach ($before as $member) {
                if (($kept[$member->user_id] ?? 0) < ($wanted[$member->user_id] ?? 0)) {
                    $kept[$member->user_id] = ($kept[$member->user_id] ?? 0) + 1;
                } else {
                    $member->delete(); // the later hands go first
                    $changed = true;
                }
            }
            $position = $before->count();
            foreach ($userIds as $userId) {
                $seen[$userId] = ($seen[$userId] ?? 0) + 1;
                if ($seen[$userId] > ($kept[$userId] ?? 0)) {
                    $tontine->members()->create(['user_id' => $userId, 'position' => ++$position, 'newcomer' => $before->firstWhere('user_id', $userId)?->newcomer ?? $tontine->previous_id !== null]);
                    $changed = true;
                }
            }
            if (! $changed) {
                return;
            }
            foreach ($tontine->members()->get() as $i => $member) {
                $member->update(['position' => $i + 1]);
            }
            $tontine->update(['decided_by' => $tontine->decided_by === 'rotation' ? 'rotation' : null]);
        });
    }

    /**
     * The next cycle, same rules and same people, still to be started. "reverse": the last becomes the first.
     * "shift": the last becomes the first and the others move back one place; after as many cycles as members, all had every place.
     */
    public function renew(Tontine $tontine, string $rotation, string $startsOn): Tontine
    {
        return $this->locked($tontine, 'finished', function (Tontine $tontine) use ($rotation, $startsOn) {
            Rule::unless(! $tontine->next()->exists(), 'tn_e_renewed');
            $people = $tontine->members()->with('user')->get()
                ->filter(fn (TontineMember $member) => $member->user && ! $member->user->trashed() && $member->user->status === 'active' && $member->user->sacco_id === $tontine->sacco_id)
                ->pluck('user_id')->values();
            Rule::unless($people->unique()->count() >= 2, 'tn_e_two');
            $order = $rotation === 'reverse' ? $people->reverse() : $people->slice(-1)->concat($people->slice(0, -1));

            return $this->create($tontine->only(['sacco_id', 'name', 'currency', 'amount', 'late_fine', 'frequency', 'receiver_pays', 'needs_project'])
                + ['starts_on' => $startsOn, 'cycle' => $tontine->cycle + 1, 'previous_id' => $tontine->id, 'decided_by' => 'rotation'], $order->all());
        });
    }

    /** @param array<int, string> $states by member id */
    public function followProjects(Tontine $tontine, array $states): void
    {
        foreach ($tontine->members()->whereNotNull('project')->whereKey(array_keys($states))->get() as $member) {
            $member->update(['project_state' => $states[$member->id]]);
        }
    }

    /** What the FC knows of these people in its other tontines. @return array<int, object{tontines: int, late: int}> by user id */
    public function pasts(Tontine $tontine): array
    {
        $users = $tontine->members()->pluck('user_id');
        $pasts = [];
        $others = Tontine::where('sacco_id', $tontine->sacco_id)->whereKeyNot($tontine->id)->where('status', '!=', 'draft')
            ->whereHas('members', fn ($members) => $members->whereIn('user_id', $users))->get();
        foreach ($others as $other) {
            foreach ($other->standing() as $line) {
                $past = $pasts[$line->member->user_id] ??= (object) ['tontines' => 0, 'late' => 0];
                $past->tontines++;
                $past->late += $line->late + $line->overdue;
            }
        }

        return $pasts;
    }

    private function shuffled(array $left): array
    {
        // random_int: nobody can guess or influence the draw
        for ($order = []; $left;) {
            [$order[]] = array_splice($left, random_int(0, count($left) - 1), 1);
        }

        return $order;
    }

    /** @param int[] $memberIds those who paid this round today */
    public function pay(Tontine $tontine, int $round, array $memberIds, bool $withFine): int
    {
        return $this->locked($tontine, 'running', function (Tontine $tontine) use ($round, $memberIds, $withFine) {
            $this->checkRound($tontine, $round);
            $late = today() > $tontine->dateOf($round);
            $paid = 0;
            foreach ($tontine->members()->whereKey($memberIds)->get() as $member) {
                if (! $tontine->owes($member->position, $round) || $member->entries()->where('round', $round)->where('type', 'payment')->exists()) {
                    continue; // nothing to pay this round, or sent twice
                }
                $this->write($tontine, $member, $round, 'payment', (float) $tontine->amount);
                if ($late && $withFine && $tontine->late_fine > 0) {
                    $this->write($tontine, $member, $round, 'fine', (float) $tontine->late_fine);
                }
                $paid++;
            }

            return $paid;
        });
    }

    /** Hands over what was received and not given yet: a late payment is given afterwards. */
    public function payOut(Tontine $tontine, int $round, float $expected, bool $incomplete): float
    {
        return $this->locked($tontine, 'running', function (Tontine $tontine) use ($round, $expected, $incomplete) {
            $this->checkRound($tontine, $round);
            $line = $tontine->rounds()->firstWhere('number', $round);
            Rule::unless($line->left > 0, 'tn_e_nothing');
            Rule::unless(abs($line->left - $expected) < 0.005, 'tn_e_changed');
            Rule::unless($incomplete || $line->collected >= $line->pot, 'tn_e_incomplete', ['amount' => $tontine->money($line->pot - $line->collected)]);
            $this->write($tontine, $line->member, $round, 'payout', $line->left);
            if ($tontine->rounds()->every->done) {
                $tontine->update(['status' => 'finished']);
            }

            return $line->left;
        });
    }

    /** A payment ticked by mistake, while its money is still there. */
    public function cancelPayment(Tontine $tontine, TontineEntry $entry): void
    {
        $this->locked($tontine, 'running', function (Tontine $tontine) use ($entry) {
            $entry = $tontine->entries()->where('type', 'payment')->findOrFail($entry->id);
            $line = $tontine->rounds()->firstWhere('number', $entry->round);
            Rule::unless($line->left >= (float) $entry->amount, 'tn_e_given');
            $tontine->entries()->where('tontine_member_id', $entry->tontine_member_id)->where('round', $entry->round)->whereIn('type', ['payment', 'fine'])->delete();
        });
    }

    private function checkRound(Tontine $tontine, int $round): void
    {
        Rule::unless($round >= 1 && $round <= $tontine->members()->count(), 'tn_e_round');
    }

    private function locked(Tontine $tontine, string $status, \Closure $work)
    {
        return DB::transaction(function () use ($tontine, $status, $work) {
            $tontine = Tontine::whereKey($tontine->id)->lockForUpdate()->firstOrFail();
            Rule::unless($tontine->status === $status, ['draft' => 'tn_e_started', 'running' => 'tn_e_not_running', 'finished' => 'tn_e_not_finished'][$status]);

            return $work($tontine);
        });
    }

    private function write(Tontine $tontine, TontineMember $member, int $round, string $type, float $amount): void
    {
        $tontine->entries()->create(['tontine_member_id' => $member->id, 'round' => $round, 'type' => $type, 'amount' => $amount, 'paid_on' => today(), 'recorded_by' => $this->by]);
    }
}
