<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksMembers;
use App\Models\AvecCycle;
use App\Models\AvecEntry;
use App\Models\AvecMember;
use App\Services\AvecBook;
use App\Support\AvecRulesPdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The cycles of an AVEC: rules, members, committee, share-out. */
class AvecController extends Controller
{
    use PicksMembers;

    public function index()
    {
        $cycles = AvecCycle::withCount(['members' => fn ($members) => $members->whereNull('left_on'), 'meetings'])
            ->withSum(['entries as credit' => fn ($entries) => $entries->where('fund', 'credit')], 'amount')
            ->withSum(['entries as social' => fn ($entries) => $entries->where('fund', 'social')], 'amount')
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")->orderByDesc('id')->paginate(15);

        return view('avec.index', ['cycles' => $cycles]);
    }

    public function create(Request $request)
    {
        $previous = $this->previous($request);

        return view('avec.create', [
            'previous' => $previous,
            'members' => $this->choosable()->get(['id', 'name', 'membership_number']),
            'selected' => $previous ? $previous->members()->whereNull('left_on')->pluck('user_id')->all() : [],
        ]);
    }

    public function store(Request $request, AvecBook $book)
    {
        $previous = $this->previous($request);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'currency' => ['required', Rule::in(['CDF', 'USD'])],
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after:starts_on',
            'meeting_days' => 'required|in:7,14',
            'share_price' => 'required|numeric|min:0.01|max:1000000000',
            'max_shares' => 'required|integer|min:1|max:5',
            'social_contribution' => 'required|numeric|min:0|max:1000000000',
            'loan_multiple' => 'required|integer|min:1|max:3',
            'max_loan_months' => 'required|integer|min:1|max:3',
            'first_loan_meeting' => 'required|integer|min:1|max:20',
            'monthly_fee' => 'required|numeric|min:0|max:20',
            'late_fee' => 'required|numeric|min:0|max:50|gte:monthly_fee',
            'fines' => 'array',
            'fines.*' => 'nullable|numeric|min:0|max:1000000000',
            'social_rules' => 'nullable|string|max:2000',
            'loan_rules' => 'nullable|string|max:2000',
            'other_rules' => 'nullable|string|max:3000',
        ], ['late_fee.gte' => __('av_e_late_fee')], collect(['name', 'currency', 'starts_on', 'ends_on', 'share_price', 'max_shares', 'social_contribution', 'loan_multiple', 'max_loan_months', 'first_loan_meeting', 'monthly_fee', 'late_fee'])->mapWithKeys(fn ($field) => [$field => __("av_{$field}")])->all());
        $data['rules'] = [
            'fines' => array_filter(array_intersect_key($data['fines'] ?? [], array_flip(AvecCycle::FINES))),
            'social' => $data['social_rules'] ?? null, 'loans' => $data['loan_rules'] ?? null, 'other' => $data['other_rules'] ?? null,
        ];
        unset($data['fines'], $data['social_rules'], $data['loan_rules'], $data['other_rules']);
        $cycle = $book->open($data + ['sacco_id' => $request->user()->sacco_id], $this->chosen($request, 2), $previous);

        return redirect()->route('avec.show', $cycle)->with('success', __('av_opened'));
    }

    public function show(AvecCycle $cycle)
    {
        $members = $cycle->members()->with(['user', 'loans' => fn ($loans) => $loans->whereNull('closed_on')])->withSum('entries as held', 'shares')->get();

        return view('avec.show', [
            'cycle' => $cycle,
            'members' => $members,
            'active' => $members->whereNull('left_on'),
            'meetings' => $cycle->meetings()->withSum(['entries as bought' => fn ($entries) => $entries->where('type', 'shares')], 'amount')->get(),
            'openMeeting' => $cycle->openMeeting(),
            'credit' => $cycle->balance('credit'),
            'social' => $cycle->balance('social'),
            'lent' => $members->sum(fn ($member) => $member->loans->sum(fn ($loan) => $loan->balance())),
            'payouts' => $cycle->isOpen() ? collect() : AvecEntry::where('avec_cycle_id', $cycle->id)->where('type', 'payout')->get()->keyBy('avec_member_id'),
            'candidates' => $cycle->isOpen() && ! $cycle->meetings()->whereNotNull('closed_at')->exists() ? $this->choosable()->whereNotIn('id', $members->pluck('user_id'))->get(['id', 'name', 'membership_number']) : collect(),
        ]);
    }

    /** The rules to read aloud and sign. */
    public function rules(AvecCycle $cycle)
    {
        $file = new AvecRulesPdf($cycle);

        return $file->make()->stream($file->name());
    }

    public function addMember(Request $request, AvecCycle $cycle, AvecBook $book)
    {
        $id = $request->validate(['user_id' => 'required|integer'])['user_id'];
        $book->addMember($cycle, $this->choosable()->findOrFail($id));

        return redirect()->route('avec.show', $cycle)->with('success', __('av_member_added'));
    }

    public function roles(Request $request, AvecCycle $cycle, AvecBook $book)
    {
        $roles = $request->validate(['roles' => 'required|array', 'roles.*' => ['nullable', Rule::in(array_keys(AvecMember::ROLES))]])['roles'];
        $book->setRoles($cycle, $roles);

        return redirect()->route('avec.show', $cycle)->with('success', __('av_roles_saved'));
    }

    public function startMeeting(Request $request, AvecCycle $cycle, AvecBook $book)
    {
        $day = $request->validate(['held_on' => 'required|date_format:Y-m-d|before_or_equal:today'], [], ['held_on' => __('av_held_on')])['held_on'];
        $meeting = $book->startMeeting($cycle, \Illuminate\Support\Carbon::createFromFormat('!Y-m-d', $day));

        return redirect()->route('avec.meetings.show', [$cycle, $meeting]);
    }

    public function closing(Request $request, AvecCycle $cycle, AvecBook $book)
    {
        if (! $cycle->isOpen()) {
            return redirect()->route('avec.show', $cycle);
        }
        $choice = $this->choice($request);

        return view('avec.closing', ['cycle' => $cycle, 'plan' => $book->preview($cycle, today(), $choice['unit'], $choice['with_social']), 'openMeeting' => $cycle->openMeeting()] + $choice);
    }

    public function close(Request $request, AvecCycle $cycle, AvecBook $book)
    {
        $choice = $this->choice($request);
        $data = $request->validate(['rest' => 'required|in:social,credit', 'expected' => 'required|numeric', 'sure' => 'accepted'], ['sure.accepted' => __('av_e_sure')]);
        $book->close($cycle, today(), $choice['unit'], $choice['with_social'], $data['rest'], (float) $data['expected']);

        return redirect()->route('avec.show', $cycle)->with('success', __('av_shared_out'));
    }

    /** The smallest note, and whether the unpaid contributions to the social fund are taken from the shares. */
    private function choice(Request $request): array
    {
        $data = $request->validate(['unit' => 'nullable|numeric|in:0.01,1,5,50,100,500,1000', 'with_social' => 'nullable|boolean']);

        return ['unit' => (float) ($data['unit'] ?? 1), 'with_social' => (bool) ($data['with_social'] ?? false)];
    }

    private function previous(Request $request): ?AvecCycle
    {
        $id = $request->validate(['previous' => 'nullable|integer'])['previous'] ?? null;

        return $id ? AvecCycle::where('status', 'closed')->findOrFail($id) : null;
    }
}
