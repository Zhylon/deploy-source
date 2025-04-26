<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use App\Login\ReadsIdToken;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Microsoft Entra ID (formerly Azure AD) with a single tenant. The user principal name is used
 * as email address, it can only contain domains that were verified by the tenant.
 */
class MicrosoftLogin extends LoginProvider
{
    use ReadsIdToken;

    protected function scopes(): array
    {
        return $this->list('allowed_groups') || $this->mappedGroups() ? ['openid'] : [];
    }

    protected function confirmationParameters(): array
    {
        return ['prompt' => 'login'];
    }

    /**
     * Everybody can create a tenant with arbitrary users, so multi-tenant endpoints are rejected.
     */
    protected function hasVerifiedEmail(SocialiteUser $user): bool
    {
        $tenant = Str::lower(trim((string) config('services.microsoft.tenant')));

        return ! in_array($tenant, ['', 'common', 'organizations', 'consumers'], true);
    }

    protected function restrictions(): array
    {
        $restrictions = [fn (SocialiteUser $user) => $this->hasVerifiedEmail($user)];

        if ($groups = $this->list('allowed_groups')) {
            $restrictions[] = fn (SocialiteUser $user) => array_intersect($groups, $this->groups($user)) !== [];
        }

        return $restrictions;
    }

    protected function isMemberOf(SocialiteUser $user, string $group): bool
    {
        return in_array($group, $this->groups($user), true);
    }

    /**
     * @return array<int, string>
     */
    private function groups(SocialiteUser $user): array
    {
        return array_map('strtolower', (array) ($this->idTokenClaims($user)['groups'] ?? []));
    }
}
