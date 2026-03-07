<?php

namespace App\Login;

/**
 * Remembers when and how the user signed in, independent of the activity in the session.
 */
class LoginSession
{
    public static function start(string $provider): void
    {
        session()->put(['login.at' => now()->getTimestamp(), 'login.provider' => $provider]);
    }

    /**
     * Whether the session has reached its maximum lifetime.
     */
    public static function isExpired(): bool
    {
        $lifetime = (int) config('login.session_max_lifetime');

        return $lifetime > 0 && self::age() > $lifetime * 60;
    }

    /**
     * Whether the user signed in recently enough to execute a critical action.
     */
    public static function isConfirmed(): bool
    {
        return self::age() <= (int) config('login.confirmation_timeout') * 60;
    }

    public static function provider(): string
    {
        return (string) session()->get('login.provider');
    }

    private static function age(): int
    {
        return now()->getTimestamp() - (int) session()->get('login.at', 0);
    }
}
