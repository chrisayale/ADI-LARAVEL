<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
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

        // The same address answers while the name is being typed: same people, same rights as the page
        if (is_string($request->query('suggest')) && $request->expectsJson()) {
            throw new HttpResponseException(response()->json($this->suggestions($members(), $request->query('suggest'), $request->url())));
        }
        if (is_string($request->query('user_id')) && ctype_digit($request->query('user_id'))) {
            return ['member' => $members()->find($request->query('user_id')), 'candidates' => collect(), 'search' => ''];
        }
        if ($search === '') {
            return ['member' => null, 'candidates' => collect(), 'search' => ''];
        }

        $exact = $members()->withCode($search)->first();
        $found = $exact ? collect([$exact]) : $members()->matching($search)->orderBy('name')->limit(12)->get();

        // Several people may have the same name: never choose for the administrator
        return ['member' => $found->count() === 1 ? $found->first() : null, 'candidates' => $found->count() > 1 ? $found : collect(), 'search' => $search];
    }

    /** The first members for what is typed so far, those with a name that starts with it before the others. */
    private function suggestions($members, string $typed, string $page): array
    {
        $typed = ltrim(mb_substr(trim($typed), 0, 100), '# ');
        if (mb_strlen($typed) < 2) {
            return ['people' => [], 'more' => false];
        }
        $start = addcslashes(mb_strtolower($typed), '%_\\') . '%';
        $found = $members->matching($typed)->orderByRaw('CASE WHEN LOWER(users.name) LIKE ? THEN 0 WHEN LOWER(users.name) LIKE ? THEN 1 ELSE 2 END', [$start, "% {$start}"])
            ->orderBy('users.name')->orderBy('users.id')->limit(9)->get();

        return [
            'people' => $found->take(8)->map(fn ($person) => [
                'name' => $person->name,
                'details' => collect([$person->membership_number, $person->phone_number, $person->zone?->name])->filter()->implode(' · '),
                'photo' => $person->profile_photo ? asset('storage/' . $person->profile_photo) : null,
                'url' => $page . '?user_id=' . $person->id,
            ])->values()->all(),
            'more' => $found->count() > 8,
        ];
    }

    /** @return array{0: ?string, 1: ?string} a period typed in a list, wrong dates being ignored */
    private function dates(Request $request): array
    {
        $read = fn (string $name) => is_string($request->query($name)) && ($date = \DateTime::createFromFormat('!Y-m-d', $request->query($name)))
            && $date->format('Y-m-d') === $request->query($name) ? $request->query($name) : null;

        return [$read('date_from'), $read('date_to')];
    }
}
