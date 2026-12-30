<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\Request;

/** Chooses the people of an AVEC or a tontine among the active members of the FC. */
trait PicksMembers
{
    private function choosable()
    {
        return User::inCurrentSacco()->where('sacco_id', auth()->user()->sacco_id)->where('status', 'active')
            ->whereHas('roles', fn ($roles) => $roles->where('name', 'member'))->orderBy('name')->orderBy('id');
    }

    /** @return int[] ids checked in the list, in the order of the names; never someone of another FC */
    private function chosen(Request $request, int $min): array
    {
        $ids = $request->validate(['members' => "required|array|min:{$min}|max:500", 'members.*' => 'integer'], ['members.*' => __('gr_choose_members', ['min' => $min])])['members'];
        $found = $this->choosable()->whereKey($ids)->pluck('id')->all();
        abort_unless(count($found) === count(array_unique($ids)), 422);

        return $found;
    }
}
