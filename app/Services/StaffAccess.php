<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * The link sent to new staff to choose their own PIN or password. It holds nothing secret for
 * long: it expires, and choosing a secret (or an admin changing it) makes it useless.
 */
class StaffAccess
{
    public const ROLES = ['collector', 'treasurer', 'boss'];

    public const HOURS = 72;

    public static function link(User $user): string
    {
        // Signed without the domain, which may differ behind the proxy
        return url(URL::temporarySignedRoute('access.show', now()->addHours(self::HOURS), ['user' => $user->id, 'key' => self::key($user)], absolute: false));
    }

    /** The account a link opens, or null when it is expired, already used or changed. */
    public static function user(Request $request): ?User
    {
        $user = $request->hasValidRelativeSignature() ? User::find((int) $request->query('user')) : null;

        return $user && $user->status === 'active' && $user->hasAnyRole(self::ROLES) && ! $user->hasAnyRole(['admin', 'super_admin'])
            && hash_equals(self::key($user), (string) $request->query('key')) ? $user : null;
    }

    private static function key(User $user): string
    {
        return substr(hash_hmac('sha256', "{$user->id}|{$user->password}|{$user->pin_code}", config('app.key')), 0, 32);
    }
}
