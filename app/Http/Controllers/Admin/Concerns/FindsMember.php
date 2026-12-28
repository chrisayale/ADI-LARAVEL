<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Finds the member of a page from what is typed, the code of a card, or a choice in the list. */
trait FindsMember
{
    /** The people who may be found; a collector sees fewer of them. */
    private function membersToFind()
    {
        return User::inCurrentSacco();
    }

    /** @return array{member: ?User, candidates: Collection, search: string} */
    private function findMember(Request $request, bool $onlyActive = false): array
    {
        // The code of a card may start with "#"
        $search = is_string($request->query('search')) ? ltrim(mb_substr(trim($request->query('search')), 0, 100), '# ') : '';
        $members = fn () => $this->membersToFind()->with('zone')->whereHas('roles', fn ($roles) => $roles->where('name', 'member'))
            ->when($onlyActive, fn ($query) => $query->where('status', 'active'));

        if (is_string($request->query('user_id')) && ctype_digit($request->query('user_id'))) {
            return ['member' => $members()->find($request->query('user_id')), 'candidates' => collect(), 'search' => ''];
        }
        if ($search === '') {
            return ['member' => null, 'candidates' => collect(), 'search' => ''];
        }

        $exact = $members()->whereRaw('LOWER(membership_number) = ?', [mb_strtolower($search)])->first();
        $found = $exact ? collect([$exact]) : $members()->matching($search)->orderBy('name')->limit(12)->get();

        // Several people may have the same name: never choose for the administrator
        return ['member' => $found->count() === 1 ? $found->first() : null, 'candidates' => $found->count() > 1 ? $found : collect(), 'search' => $search];
    }

    /** @return array{0: ?string, 1: ?string} a period typed in a list, wrong dates being ignored */
    private function dates(Request $request): array
    {
        $read = fn (string $name) => is_string($request->query($name)) && ($date = \DateTime::createFromFormat('!Y-m-d', $request->query($name)))
            && $date->format('Y-m-d') === $request->query($name) ? $request->query($name) : null;

        return [$read('date_from'), $read('date_to')];
    }
}
