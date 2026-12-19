<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Support\Arr;
use Laravel\Socialite\Two\User as SocialiteUser;

class OidcLogin extends LoginProvider
{
    protected function scopes(): array
    {
        return array_filter(explode(' ', (string) ($this->config['scopes'] ?? '')));
    }

    protected function confirmationParameters(): array
    {
        return ['prompt' => 'login'];
    }

    protected function hasVerifiedEmail(SocialiteUser $user): bool
    {
        return filter_var($user->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    protected function restrictions(): array
    {
        return $this->list('allowed_groups') ? [fn (SocialiteUser $user) => collect($this->list('allowed_groups'))->contains(fn (string $group): bool => $this->isMemberOf($user, $group))] : [];
    }

    /**
     * The claim may be nested, e.g. "realm_access.roles". Keycloak prefixes groups with a slash.
     */
    protected function isMemberOf(SocialiteUser $user, string $group): bool
    {
        $groups = array_map(
            fn (int|float|string|bool $group): string => ltrim(strtolower((string) $group), '/'),
            array_filter((array) Arr::get($user->getRaw(), $this->config['groups_claim'] ?? 'groups'), is_scalar(...))
        );

        return in_array(ltrim($group, '/'), $groups, true);
    }
}
