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
        return $this->list('allowed_groups') ? [$this->isInGroup(...)] : [];
    }

    /**
     * The claim may be nested, e.g. "realm_access.roles". Keycloak prefixes groups with a slash.
     */
    private function isInGroup(SocialiteUser $user): bool
    {
        $groups = array_map(
            fn ($group) => ltrim(strtolower((string) $group), '/'),
            array_filter((array) Arr::get($user->getRaw(), $this->config['groups_claim'] ?? 'groups'), 'is_scalar')
        );
        $allowed = array_map(fn ($group) => ltrim($group, '/'), $this->list('allowed_groups'));

        return array_intersect($allowed, $groups) !== [];
    }
}
