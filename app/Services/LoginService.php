<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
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
    private const MAX_PER_MINUTE = 5;

    // A PIN has only 10,000 values, so accounts with one get a longer block too
    private const MAX_PIN_PER_HOUR = 10;

    /** @throws ValidationException when the sign-in is refused */
    public function attempt(string $email, string $secret, bool $remember): User
    {
        $key = 'login:' . hash('sha256', Str::lower(trim($email)));

        try {
            // One try at a time per account, so that parallel requests are all counted
            return Cache::lock("{$key}:lock", 10)->block(5, fn () => $this->check($key, $email, $secret, $remember));
        } catch (LockTimeoutException) {
            $this->refuse(__('lg_too_many', ['minutes' => 1]));
        }
    }

    private function check(string $key, string $email, string $secret, bool $remember): User
    {
        $user = User::where('email', $email)->first();
        $hasPin = $user && $user->pin_code && ! $user->hasAnyRole(['admin', 'super_admin']);

        $wait = RateLimiter::tooManyAttempts("{$key}:minute", self::MAX_PER_MINUTE) ? RateLimiter::availableIn("{$key}:minute") : 0;
        if ($hasPin && RateLimiter::tooManyAttempts("{$key}:hour", self::MAX_PIN_PER_HOUR)) {
            $wait = max($wait, RateLimiter::availableIn("{$key}:hour"));
        }
        if ($wait > 0) {
            $this->refuse(__('lg_too_many', ['minutes' => (int) ceil($wait / 60)]));
        }

        $valid = $user && (Hash::check($secret, $user->password) || ($hasPin && Hash::check($secret, $user->pin_code)));
        if (! $valid) {
            RateLimiter::hit("{$key}:minute", 60);
            RateLimiter::hit("{$key}:hour", 3600);
            $this->refuse(__('lg_bad_credentials'));
        }

        RateLimiter::clear("{$key}:minute");
        RateLimiter::clear("{$key}:hour");

        if ($user->status !== 'active') {
            $this->refuse(__('lg_inactive'));
        }

        Auth::login($user, $remember);

        return $user;
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
