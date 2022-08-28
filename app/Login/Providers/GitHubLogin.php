<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Socialite only returns the verified primary address of a GitHub account.
 */
class GitHubLogin extends LoginProvider
{
    protected function scopes(): array
    {
        return $this->restrictions() ? ['read:org'] : [];
    }

    protected function restrictions(): array
    {
        return array_filter([
            $this->list('allowed_organizations') ? fn (SocialiteUser $user) => $this->isInOrganization($user) : null,
            $this->list('allowed_teams') ? fn (SocialiteUser $user) => $this->isInTeam($user) : null,
        ]);
    }

    private function isInOrganization(SocialiteUser $user): bool
    {
        return collect($this->list('allowed_organizations'))->contains(
            fn (string $organization) => $this->isActive($user, 'user/memberships/orgs/'.rawurlencode($organization))
        );
    }

    /**
     * Teams are configured as "organization/team-slug".
     */
    private function isInTeam(SocialiteUser $user): bool
    {
        return collect($this->list('allowed_teams'))->contains(function (string $team) use ($user) {
            [$organization, $slug] = array_map('rawurlencode', explode('/', $team, 2) + ['', '']);

            return $this->isActive($user, "orgs/$organization/teams/$slug/memberships/".rawurlencode((string) $user->getNickname()));
        });
    }

    /**
     * Invited users have a "pending" membership until they accept the invitation.
     */
    private function isActive(SocialiteUser $user, string $path): bool
    {
        $response = $this->api($user)->get($path);

        return $response->successful() && 'active' === $response->json('state');
    }

    private function api(SocialiteUser $user): PendingRequest
    {
        return Http::baseUrl('https://api.github.com')->accept('application/vnd.github+json')->withToken($user->token)->timeout(10);
    }
}
