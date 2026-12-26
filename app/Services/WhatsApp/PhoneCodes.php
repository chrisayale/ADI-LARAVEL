<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use App\Services\LoginService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * A member who forgot the PIN proves to hold the phone with a 6-digit code.
 * Members only: the accounts that handle money are not opened by a phone.
 */
class PhoneCodes
{
    public const MINUTES = 10;

    private const TRIES = 5;

    private const PER_HOUR = 3;

    public function __construct(private Gateway $gateway) {}

    /** Members who can sign in with this phone number. */
    public static function members(string $phone): Collection
    {
        return User::withPhone($phone)->role('member')->where('status', 'active')
            ->whereHas('sacco', fn ($sacco) => $sacco->where('status', 'active'))
            ->with('sacco')->orderBy('id')->get()
            // Someone who is also in the staff keeps the way of the staff
            ->reject(fn (User $user) => $user->hasAnyRole(['admin', 'super_admin', 'treasurer', 'collector', 'boss']))->values();
    }

    /** Seconds before another code may be asked, 0 when it is allowed now. Known or not, a number is treated alike. */
    public function wait(string $phone): int
    {
        $key = 'phone-code:' . hash('sha256', $phone);
        foreach (['minute' => 1, 'hour' => self::PER_HOUR] as $period => $max) {
            if (RateLimiter::tooManyAttempts("{$key}:{$period}", $max)) {
                return max(1, RateLimiter::availableIn("{$key}:{$period}"));
            }
        }
        RateLimiter::hit("{$key}:minute", 60);
        RateLimiter::hit("{$key}:hour", 3600);

        return 0;
    }

    /** @return string the request, to be kept in the visitor's session */
    public function start(string $phone): string
    {
        $request = Str::random(40);
        $known = self::members($phone)->isNotEmpty();
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // An unknown number gets a request too, that no code opens
        Cache::put($this->key($request), ['hash' => $known ? $this->hash($request, $code) : null, 'tries' => 0], now()->addMinutes(self::MINUTES));

        if ($known) {
            // After the answer: its delay must not tell that the number is known
            dispatch(function () use ($phone, $code, $request) {
                $result = app(Gateway::class)->send($phone, __('wa_code', ['code' => $code, 'minutes' => self::MINUTES], Notifier::LOCALE), "code:{$request}");
                if ($result !== SendResult::Sent) {
                    Log::warning("WhatsApp code not sent: {$result->name}");
                }
            })->afterResponse();
        }

        return $request;
    }

    /** True once at most: a code works a single time. */
    public function verify(string $request, string $code): bool
    {
        try {
            return Cache::lock($this->key($request) . ':lock', 10)->block(5, function () use ($request, $code) {
                $entry = Cache::get($this->key($request));
                if (! $entry || $entry['tries'] >= self::TRIES) {
                    return false;
                }
                if ($entry['hash'] && hash_equals($entry['hash'], $this->hash($request, $code))) {
                    Cache::forget($this->key($request));

                    return true;
                }
                Cache::put($this->key($request), ['tries' => $entry['tries'] + 1] + $entry, now()->addMinutes(self::MINUTES));

                return false;
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    public function changeSecret(User $user, string $secret, LoginService $logins): void
    {
        // With a PIN, the password is replaced too: an old one must not keep opening the account
        $user->forceFill($user->pin_code
            ? ['pin_code' => Hash::make($secret), 'password' => Str::random(64)]
            : ['password' => $secret]);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $logins->unblock($user);

        if ($phone = Gateway::number($user->phone_number)) {
            dispatch(fn () => app(Gateway::class)->send($phone, __('wa_code_changed', [], Notifier::LOCALE), 'changed:' . Str::uuid()))->afterResponse();
        }
    }

    private function key(string $request): string
    {
        return "phone-code:request:{$request}";
    }

    private function hash(string $request, string $code): string
    {
        return hash_hmac('sha256', "{$request}|{$code}", config('app.key'));
    }
}
