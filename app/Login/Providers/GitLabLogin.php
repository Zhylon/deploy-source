<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Two\User as SocialiteUser;

class GitLabLogin extends LoginProvider
{
    protected function scopes(): array
    {
        return $this->restrictions() ? ['openid'] : [];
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

        return [fn (SocialiteUser $user) => $this->isInGroup($user)];
    }

    /**
     * The user info contains the full path of all groups, including inherited memberships.
     */
    private function isInGroup(SocialiteUser $user): bool
    {
        $host = rtrim(config('services.gitlab.host') ?: 'https://gitlab.com', '/');
        $response = Http::acceptJson()->withToken($user->token)->timeout(10)->get("$host/oauth/userinfo");

        $groups = array_map('strtolower', (array) $response->json('groups'));

        return $response->successful() && array_intersect($this->list('allowed_groups'), $groups) !== [];
    }
}
