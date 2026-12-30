<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AvecMember;
use App\Models\Tontine;

/** The passbook of the member. Nothing can be changed here. */
class GroupController extends Controller
{
    public function avec()
    {
        $places = AvecMember::where('user_id', auth()->id())->whereHas('cycle')->with(['cycle', 'loans' => fn ($loans) => $loans->orderByDesc('id'),
            'entries' => fn ($entries) => $entries->with('meeting')->orderByDesc('id')])->orderByDesc('id')->get();

        return view('member.avec', ['places' => $places]);
    }

    public function tontines()
    {
        $tontines = Tontine::where('status', '!=', 'draft')->whereHas('members', fn ($members) => $members->where('user_id', auth()->id()))->orderByDesc('id')->get()
            ->each(function (Tontine $tontine) {
                $tontine->mine = $tontine->hands()->where('user_id', auth()->id())->values();
                $tontine->lines = $tontine->rounds();
                $tontine->paid = $tontine->entries()->whereIn('tontine_member_id', $tontine->mine->pluck('id'))->where('type', 'payment')->orderBy('paid_on')->get()->groupBy('round');
                $tontine->mine_owed = $tontine->standing()->only($tontine->mine->pluck('id'))->sum('owed');
            });

        return view('member.tontines', ['tontines' => $tontines]);
    }
}
