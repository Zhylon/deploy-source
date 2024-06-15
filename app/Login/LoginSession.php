<?php

namespace App\Login;

use Illuminate\Http\Request;

/**
 * Remembers when and how the user signed in, independent of the activity in the session.
 */
class LoginSession
{
    public static function start(Request $request, string $provider): void
    {
        $request->session()->put(['login.at' => now()->getTimestamp(), 'login.provider' => $provider]);
    }

    /**
     * Whether the session has reached its maximum lifetime.
     */
    public static function isExpired(Request $request): bool
    {
        $lifetime = (int) config('login.session_max_lifetime');

        return $lifetime > 0 && self::age($request) > $lifetime * 60;
    }

    /**
     * Whether the user signed in recently enough to execute a critical action.
     */
    public static function isConfirmed(Request $request): bool
    {
        return self::age($request) <= (int) config('login.confirmation_timeout') * 60;
    }

    public static function provider(Request $request): string
    {
        return (string) $request->session()->get('login.provider');
    }

    private static function age(Request $request): int
    {
        return now()->getTimestamp() - (int) $request->session()->get('login.at', 0);
    }
}
