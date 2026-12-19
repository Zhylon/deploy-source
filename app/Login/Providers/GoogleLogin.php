<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

class GoogleLogin extends LoginProvider
{
    /**
     * Preselect the Google Workspace domain. This is only a hint for the user interface,
     * the domain is checked again when the user returns.
     */
    protected function parameters(): array
    {
        $domains = $this->list('allowed_domains');

        // Listed users may use an account outside of the domain.
        if ($domains === [] || $this->list('allowed_users') !== []) {
            return [];
        }

        return ['hd' => count($domains) === 1 ? $domains[0] : '*'];
    }

    protected function hasVerifiedEmail(SocialiteUser $user): bool
    {
        return filter_var($user->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Everybody can create a Google account with a foreign address, only accounts that are
     * managed by the Google Workspace of the domain have the "hd" claim.
     */
    protected function restrictions(): array
    {
        if (! $domains = $this->list('allowed_domains')) {
            return [];
        }

        return [fn (SocialiteUser $user): bool => in_array(Str::lower((string) ($user->getRaw()['hd'] ?? '')), $domains, true)];
    }
}
