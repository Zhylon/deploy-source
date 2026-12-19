<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Socialite only returns the verified primary address of a GitHub account.
 */
class GitHubLogin extends LoginProvider
{
    protected function scopes(): array
    {
        return $this->restrictions() || $this->mappedGroups() ? ['read:org'] : [];
    }

    protected function restrictions(): array
    {
        return array_filter([
            $this->list('allowed_organizations') ? $this->isInOrganization(...) : null,
            $this->list('allowed_teams') ? $this->isInTeam(...) : null,
        ]);
    }

    private function isInOrganization(SocialiteUser $user): bool
    {
        return collect($this->list('allowed_organizations'))->contains(fn (string $organization): bool => $this->isMemberOf($user, $organization));
    }

    private function isInTeam(SocialiteUser $user): bool
    {
        return collect($this->list('allowed_teams'))->contains(fn (string $team): bool => Str::contains($team, '/') && $this->isMemberOf($user, $team));
    }

    /**
     * Teams are configured as "organization/team-slug", organizations only with their name.
     */
    protected function isMemberOf(SocialiteUser $user, string $group): bool
    {
        if (! Str::contains($group, '/')) {
            return $this->isActive($user, 'user/memberships/orgs/'.rawurlencode($group));
        }

        [$organization, $slug] = array_map(rawurlencode(...), explode('/', $group, 2));

        return $this->isActive($user, "orgs/$organization/teams/$slug/memberships/".rawurlencode((string) $user->getNickname()));
    }

    /**
     * Invited users have a "pending" membership until they accept the invitation.
     */
    private function isActive(SocialiteUser $user, string $path): bool
    {
        $response = $this->api($user)->get($path);

        return $response->successful() && $response->json('state') === 'active';
    }

    private function api(SocialiteUser $user): PendingRequest
    {
        return Http::baseUrl('https://api.github.com')->accept('application/vnd.github+json')->withToken($user->token)->timeout(10);
    }
}
