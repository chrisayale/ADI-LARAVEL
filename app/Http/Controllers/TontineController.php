<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksMembers;
use App\Models\Tontine;
use App\Models\TontineEntry;
use App\Services\TontineBook;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TontineController extends Controller
{
    use PicksMembers;

    public function __construct(private TontineBook $book)
    {
    }

    public function index()
    {
        return view('tontines.index', ['tontines' => Tontine::withCount('members')
            ->withCount(['entries as given' => fn ($entries) => $entries->where('type', 'payout')->select(\DB::raw('COUNT(DISTINCT round)'))])
            ->orderByRaw("CASE status WHEN 'running' THEN 0 WHEN 'draft' THEN 1 ELSE 2 END")->orderByDesc('id')->paginate(15)]);
    }

    public function create()
    {
        return view('tontines.create', ['members' => $this->choosable()->get(['id', 'name', 'membership_number'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'currency' => ['required', Rule::in(['CDF', 'USD'])],
            'amount' => 'required|numeric|min:0.01|max:1000000000',
            'late_fine' => 'required|numeric|min:0|max:1000000000',
            'frequency' => ['required', Rule::in(Tontine::FREQUENCIES)],
            'starts_on' => 'required|date_format:Y-m-d',
            'receiver_pays' => 'required|boolean',
            'needs_project' => 'required|boolean',
        ], [], ['name' => __('tn_name'), 'amount' => __('tn_amount'), 'late_fine' => __('tn_late_fine'), 'frequency' => __('tn_frequency'), 'starts_on' => __('tn_starts_on'), 'receiver_pays' => __('tn_receiver_pays'), 'needs_project' => __('tn_needs_project')]);
        $tontine = $this->book->create($data + ['sacco_id' => $request->user()->sacco_id], $this->chosenHands($request));

        return redirect()->route('tontines.show', $tontine)->with('success', __('tn_created'));
    }

    public function show(Request $request, Tontine $tontine)
    {
        $rounds = $tontine->rounds();
        $asked = $request->query('round');
        $round = (is_string($asked) && ctype_digit($asked) ? $rounds->firstWhere('number', (int) $asked) : null) ?? $rounds->first(fn ($line) => ! $line->done) ?? $rounds->last();

        return view('tontines.show', [
            'tontine' => $tontine, 'rounds' => $rounds, 'round' => $round,
            'members' => $tontine->hands(),
            'standing' => $tontine->status === 'draft' ? collect() : $tontine->standing(),
            'pasts' => $tontine->status === 'draft' ? $this->book->pasts($tontine) : [],
            'choosable' => $tontine->status === 'draft' && $request->user()->hasRole('admin') ? $this->choosable()->get(['id', 'name', 'membership_number']) : collect(),
            'entries' => $round ? $tontine->entries()->where('round', $round->number)->get()->groupBy('type')->map->keyBy('tontine_member_id') : collect(),
            'late' => $round && today() > $round->date,
        ]);
    }

    /** Saves the preparation; the same button can also draw the order or start the tontine. */
    public function prepare(Request $request, Tontine $tontine)
    {
        $data = $request->validate([
            'then' => ['nullable', Rule::in(['draw', 'start'])],
            'decided_by' => ['nullable', 'required_unless:then,draw', Rule::in(Tontine::DECISIONS)],
            'lines' => 'required|array',
            'lines.*.position' => 'required|integer|min:1',
            'lines.*.newcomer' => 'nullable|boolean',
            'lines.*.project' => 'nullable|string|max:255',
            'lines.*.kind' => ['nullable', Rule::in(Tontine::PROJECT_KINDS)],
        ], ['decided_by.*' => __('tn_e_decided')], ['lines.*.position' => __('tn_round'), 'lines.*.project' => __('tn_project')]);
        $then = $data['then'] ?? null;
        $this->book->prepare($tontine, $data['lines'], $data['decided_by'] ?? null, $then);

        return $this->back($tontine, __(['draw' => 'tn_drawn', 'start' => 'tn_started'][$then] ?? 'tn_order_saved'));
    }

    public function members(Request $request, Tontine $tontine)
    {
        $this->book->setMembers($tontine, $this->chosenHands($request));

        return $this->back($tontine, __('tn_members_saved'));
    }

    public function renew(Request $request, Tontine $tontine)
    {
        $data = $request->validate(['rotation' => ['required', Rule::in(['reverse', 'shift'])], 'starts_on' => 'required|date_format:Y-m-d'], [], ['rotation' => __('tn_rotation'), 'starts_on' => __('tn_starts_on')]);

        return $this->back($this->book->renew($tontine, $data['rotation'], $data['starts_on']), __('tn_renewed'));
    }

    public function projects(Request $request, Tontine $tontine)
    {
        $states = $request->validate(['states' => 'required|array', 'states.*' => ['required', Rule::in(Tontine::PROJECT_STATES)]])['states'];
        $this->book->followProjects($tontine, $states);

        return $this->back($tontine, __('tn_projects_saved'));
    }

    /** Only before it starts: no money was received yet. */
    public function destroy(Tontine $tontine)
    {
        \App\Exceptions\GroupRuleException::unless($tontine->status === 'draft', 'tn_e_started');
        $tontine->delete();

        return redirect()->route('tontines.index')->with('success', __('tn_deleted'));
    }

    public function pay(Request $request, Tontine $tontine)
    {
        $data = $request->validate(['round' => 'required|integer|min:1', 'members' => 'required|array|min:1', 'members.*' => 'integer', 'fine' => 'nullable|boolean'], ['members.*' => __('tn_e_nobody')]);
        $paid = $this->book->pay($tontine, (int) $data['round'], $data['members'], (bool) ($data['fine'] ?? false));

        return $this->back($tontine, trans_choice('tn_paid', $paid, ['count' => $paid]), (int) $data['round']);
    }

    public function payOut(Request $request, Tontine $tontine)
    {
        $data = $request->validate(['round' => 'required|integer|min:1', 'expected' => 'required|numeric', 'incomplete' => 'nullable|boolean']);
        $amount = $this->book->payOut($tontine, (int) $data['round'], (float) $data['expected'], (bool) ($data['incomplete'] ?? false));

        return $this->back($tontine, __('tn_given', ['amount' => $tontine->money($amount)]), (int) $data['round']);
    }

    public function cancelPayment(Tontine $tontine, TontineEntry $entry)
    {
        $this->book->cancelPayment($tontine, $entry);

        return $this->back($tontine, __('tn_cancelled'), $entry->round);
    }

    /** @return int[] once per hand: first everyone's first hand, then the second ones, so that the turns of a person are spread */
    private function chosenHands(Request $request): array
    {
        $ids = $this->chosen($request, 2);
        $hands = $request->validate(['hands' => 'nullable|array', 'hands.*' => 'nullable|integer|min:1|max:' . Tontine::MAX_HANDS], [], ['hands.*' => __('tn_hands')])['hands'] ?? [];
        $list = [];
        for ($hand = 1; $hand <= Tontine::MAX_HANDS; $hand++) {
            $list = array_merge($list, array_filter($ids, fn (int $id) => ($hands[$id] ?? 1) >= $hand));
        }

        return $list;
    }

    private function back(Tontine $tontine, string $message, ?int $round = null)
    {
        return redirect()->route('tontines.show', array_filter(['tontine' => $tontine, 'round' => $round]))->with('success', $message);
    }
}
