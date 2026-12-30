<?php

namespace App\Http\Controllers;

use App\Models\AvecCycle;
use App\Models\AvecEntry;
use App\Models\AvecMeeting;
use App\Models\AvecMember;
use App\Services\AvecBook;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** One meeting, in the order of the training guide: roll call, social fund, shares, repayments, loans, count. */
class AvecMeetingController extends Controller
{
    public function __construct(private AvecBook $book)
    {
    }

    public function show(AvecCycle $cycle, AvecMeeting $meeting)
    {
        $members = $cycle->members()->with('user')->withSum('entries as held', 'shares')->get();
        $entries = $meeting->entries()->with('loan')->orderBy('id')->get();
        $before = $cycle->meetings()->where('number', $meeting->number - 1)->first();

        return view('avec.meeting', [
            'cycle' => $cycle, 'meeting' => $meeting, 'before' => $before,
            'members' => $members->filter(fn ($member) => ! $member->left_on || $member->left_on >= $meeting->held_on)->keyBy('id'),
            'active' => $members->whereNull('left_on')->each(fn ($member) => $member->setRelation('cycle', $cycle))->each(fn ($member) => $member->arrears = $member->socialArrears()),
            'sheet' => $entries->whereIn('type', ['shares', 'social'])->groupBy('avec_member_id'),
            'operations' => $entries->whereNotIn('type', ['shares', 'social']),
            'loans' => $cycle->loans()->whereNull('closed_on')->with('member.user')->orderBy('due_on')->get(),
            'credit' => $meeting->closed_at ? (float) $meeting->credit_balance : $cycle->balance('credit'),
            'social' => $meeting->closed_at ? (float) $meeting->social_balance : $cycle->balance('social'),
        ]);
    }

    public function sheet(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $data = $request->validate([
            'lines' => 'required|array',
            'lines.*.presence' => ['required', Rule::in(AvecMeeting::PRESENCE)],
            'lines.*.social' => 'nullable|integer|min:0|max:500',
            'lines.*.shares' => 'nullable|integer|min:0|max:10000',
        ]);
        $this->book->saveSheet($meeting, array_map(fn ($line) => ['presence' => $line['presence'], 'social' => (int) ($line['social'] ?? 0), 'shares' => (int) ($line['shares'] ?? 0)], $data['lines']));

        return $this->back($cycle, $meeting, 'av_sheet_saved', 'loans');
    }

    public function fine(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $data = $request->validate($this->amount() + ['reason' => 'required|string|max:255']);
        $this->book->fine($meeting, $this->member($request, $cycle), (float) $data['amount'], $data['reason']);

        return $this->back($cycle, $meeting, 'av_saved', 'others');
    }

    public function grant(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $data = $request->validate($this->amount() + ['reason' => 'required|string|max:255']);
        $this->book->grant($meeting, $this->member($request, $cycle), (float) $data['amount'], $data['reason']);

        return $this->back($cycle, $meeting, 'av_saved', 'others');
    }

    public function withdraw(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $shares = $request->validate(['shares' => 'required|integer|min:1|max:100000'])['shares'];
        $this->book->withdraw($meeting, $this->member($request, $cycle), (int) $shares);

        return $this->back($cycle, $meeting, 'av_saved', 'others');
    }

    public function lend(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $data = $request->validate($this->amount() + ['months' => 'required|integer|min:1|max:3', 'purpose' => 'nullable|string|max:255']);
        $this->book->lend($meeting, $this->member($request, $cycle), (float) $data['amount'], (int) $data['months'], $data['purpose'] ?? null);

        return $this->back($cycle, $meeting, 'av_saved', 'loans');
    }

    public function repay(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $data = $request->validate($this->amount() + ['loan_id' => 'required|integer']);
        $this->book->repay($meeting, $cycle->loans()->findOrFail($data['loan_id']), (float) $data['amount']);

        return $this->back($cycle, $meeting, 'av_saved', 'loans');
    }

    public function leave(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $member = $this->member($request, $cycle);
        $amount = $this->book->leave($meeting, $member);

        return redirect()->route('avec.meetings.show', [$cycle, $meeting])->with('success', __('av_left', ['name' => $member->user->name, 'amount' => $cycle->money($amount)]));
    }

    public function undo(AvecCycle $cycle, AvecMeeting $meeting, AvecEntry $entry)
    {
        $this->book->undo($meeting, $entry);

        return $this->back($cycle, $meeting, 'av_undone', 'done');
    }

    public function close(Request $request, AvecCycle $cycle, AvecMeeting $meeting)
    {
        $data = $request->validate(['credit' => 'required|numeric|min:0', 'social' => 'nullable|numeric|min:0', 'note' => 'nullable|string|max:255'], [], ['credit' => __('av_fund_credit'), 'social' => __('av_fund_social')]);
        $this->book->closeMeeting($meeting, (float) $data['credit'], (float) ($data['social'] ?? 0), $data['note'] ?? null);

        return redirect()->route('avec.show', $cycle)->with('success', __('av_meeting_done', ['number' => $meeting->number]));
    }

    private function amount(): array
    {
        return ['amount' => 'required|numeric|min:0.01|max:1000000000000'];
    }

    private function member(Request $request, AvecCycle $cycle): AvecMember
    {
        return $cycle->members()->findOrFail($request->validate(['member_id' => 'required|integer'])['member_id']);
    }

    private function back(AvecCycle $cycle, AvecMeeting $meeting, string $message, string $part)
    {
        return redirect()->to(route('avec.meetings.show', [$cycle, $meeting]) . "#{$part}")->with('success', __($message));
    }
}
