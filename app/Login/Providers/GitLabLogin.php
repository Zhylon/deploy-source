<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Two\User as SocialiteUser;

class GitLabLogin extends LoginProvider
{
    protected function scopes(): array
    {
        return $this->restrictions() || $this->mappedGroups() ? ['openid'] : [];
    }

    /**
     * Self-managed instances may allow unconfirmed addresses.
     */
    protected function hasVerifiedEmail(SocialiteUser $user): bool
    {
        return ! empty($user->getRaw()['confirmed_at']);
    }

    protected function restrictions(): array
    {
        if (! $this->list('allowed_groups')) {
            return [];
        }

        return [fn (SocialiteUser $user): bool => array_intersect($this->list('allowed_groups'), $this->groups($user)) !== []];
    }

    protected function isMemberOf(SocialiteUser $user, string $group): bool
    {
        return in_array($group, $this->groups($user), true);
    }

    /**
     * The user info contains the full path of all groups, including inherited memberships.
     *
     * @return array<int, string>
     */
    private function groups(SocialiteUser $user): array
    {
        $host = rtrim(config('services.gitlab.host') ?: 'https://gitlab.com', '/');
        $response = Http::acceptJson()->withToken($user->token)->timeout(10)->get("$host/oauth/userinfo");

        return $response->successful() ? array_map(strtolower(...), (array) $response->json('groups')) : [];
    }
}
