<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Signs in with a password or a 4-digit PIN. Failures are counted per account
 * and not per IP address: behind Cloudflare the address changes all the time.
 */
class LoginService
{
    public function __construct(private MyAccounts $accounts) {}

    private const MAX_PER_MINUTE = 5;

    // A PIN has only 10,000 values, so accounts with one get a longer block too
    private const MAX_PIN_PER_HOUR = 10;

    /**
     * @param string $login e-mail address or phone number
     * @throws ValidationException when the sign-in is refused
     */
    public function attempt(string $login, string $secret, bool $remember): User
    {
        // One person has an account in each SACCO, and a family may share one phone number
        $users = str_contains($login, '@')
            ? User::where('email', $login)->get()
            : User::withPhone($login)->orderBy('id')->get();

        // The same count whether the e-mail address or the phone number is typed
        $keys = $users->map(fn (User $user) => $this->key($user->email))->all() ?: [$this->key($login)];

        try {
            // One try at a time per account, so that parallel requests are all counted
            return $this->locked($keys, fn () => $this->check($users, $keys, $secret, $remember));
        } catch (LockTimeoutException) {
            $this->refuse(__('lg_too_many', ['minutes' => 1]));
        }
    }

    /** The secret was just changed: earlier failures no longer count. */
    public function unblock(User $user): void
    {
        RateLimiter::clear($this->key($user->email) . ':minute');
        RateLimiter::clear($this->key($user->email) . ':hour');
    }

    private function key(string $login): string
    {
        return 'login:' . hash('sha256', Str::lower(trim($login)));
    }

    private function locked(array $keys, \Closure $callback): User
    {
        sort($keys); // always in the same order, so that two requests never wait for each other

        foreach ($keys as $key) {
            $next = $callback;
            $callback = fn () => Cache::lock("{$key}:lock", 10)->block(5, $next);
        }

        return $callback();
    }

    private function check(Collection $users, array $keys, string $secret, bool $remember): User
    {
        $waits = $users->map(fn (User $user) => $this->wait($this->key($user->email), $this->hasPin($user)));
        $wait = $users->isEmpty() ? $this->wait($keys[0], false) : $waits->min();
        if ($wait > 0) {
            $this->refuse(__('lg_too_many', ['minutes' => (int) ceil($wait / 60)]));
        }

        // A blocked account is left out, even with the right secret
        $open = $users->filter(fn (User $user, int $i) => $waits[$i] === 0);
        $matches = $open->filter(fn (User $user) => Hash::check($secret, $user->password)
            || ($this->hasPin($user) && Hash::check($secret, $user->pin_code)));

        // The secret was also tried on the other accounts with this phone number. Without
        // counting it, putting someone's number in one's own profile would let one guess their PIN.
        $tried = $open->reject(fn (User $user) => $matches->contains($user))->map(fn (User $user) => $this->key($user->email))->all();
        foreach ($users->isEmpty() ? $keys : $tried as $key) {
            RateLimiter::hit("{$key}:minute", 60);
            RateLimiter::hit("{$key}:hour", 3600);
        }

        if ($matches->isEmpty()) {
            $this->refuse(__('lg_bad_credentials'));
        }
        $matches->each(fn (User $user) => $this->unblock($user));

        $active = $matches->where('status', 'active');
        if ($active->isEmpty()) {
            $this->refuse(__('lg_inactive'));
        }

        // Same number and same code in several SACCOs: the person then chooses one of them
        $usable = $active->filter(fn (User $user) => MyAccounts::isOpen($user));
        $user = $usable->first() ?? $active->first();
        $this->accounts->remember($usable);
        Auth::login($user, $remember);

        return $user;
    }

    private function hasPin(User $user): bool
    {
        return $user->pin_code && ! $user->hasAnyRole(['admin', 'super_admin']);
    }

    /** Seconds before the account may try again */
    private function wait(string $key, bool $hasPin): int
    {
        $wait = RateLimiter::tooManyAttempts("{$key}:minute", self::MAX_PER_MINUTE) ? RateLimiter::availableIn("{$key}:minute") : 0;
        if ($hasPin && RateLimiter::tooManyAttempts("{$key}:hour", self::MAX_PIN_PER_HOUR)) {
            $wait = max($wait, RateLimiter::availableIn("{$key}:hour"));
        }

        return $wait;
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
