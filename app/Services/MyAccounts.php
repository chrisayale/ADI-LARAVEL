<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * A person has one account in each SACCO. Only the accounts whose PIN or password was given at
 * sign-in are kept here: sharing a phone number proves nothing, as anyone can type one in a profile.
 */
class MyAccounts
{
    private const SESSION = 'my_accounts';

    public function __construct(private Session $session) {}

    /** @param Collection<int, User> $users accounts opened by the secret just given */
    public function remember(Collection $users): void
    {
        $this->session->put(self::SESSION, $users->mapWithKeys(fn (User $user) => [$user->id => $this->mark($user)])->all());
    }

    /** Accounts that can be opened now without signing in again. @return Collection<int, User> */
    public function all(): Collection
    {
        $marks = $this->session->get(self::SESSION, []);

        return count($marks) < 2 ? new Collection : User::with(['sacco', 'roles'])->whereKey(array_keys($marks))->orderBy('id')->get()
            ->filter(fn (User $user) => self::isOpen($user) && hash_equals($marks[$user->id], $this->mark($user)))->values();
    }

    public function open(int $id): ?User
    {
        $user = $this->all()->firstWhere('id', $id);
        if (! $user) {
            return null;
        }

        // Nothing of one SACCO may follow into another, except the language and this list
        $keep = $this->session->only([self::SESSION, 'locale']);
        $remember = request()->cookies->has(Auth::guard('web')->getRecallerName());
        $this->session->invalidate();
        $this->session->put($keep);
        Auth::login($user, $remember);

        return $user;
    }

    public static function isOpen(User $user): bool
    {
        return $user->status === 'active' && ($user->sacco === null || $user->sacco->isActive());
    }

    /** Changes with the PIN and the password: a new secret must be given again. */
    private function mark(User $user): string
    {
        return hash_hmac('sha256', "{$user->id}|{$user->password}|{$user->pin_code}", config('app.key'));
    }
}
