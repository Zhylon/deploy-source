<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Gitea and Forgejo have the same API.
 */
class GiteaLogin extends LoginProvider
{
    protected function hasVerifiedEmail(SocialiteUser $user): bool
    {
        return collect($this->api($user)->get('user/emails')->throw()->json())->contains(
            fn ($email): bool => Str::lower($email['email']) === Str::lower((string) $user->getEmail()) && $email['verified']
        );
    }

    protected function restrictions(): array
    {
        return $this->list('allowed_organizations') ? [$this->isInOrganization(...)] : [];
    }

    private function isInOrganization(SocialiteUser $user): bool
    {
        return array_intersect($this->list('allowed_organizations'), $this->organizations($user)) !== [];
    }

    protected function isMemberOf(SocialiteUser $user, string $group): bool
    {
        return in_array($group, $this->organizations($user), true);
    }

    /**
     * @return array<int, string>
     */
    private function organizations(SocialiteUser $user): array
    {
        return collect($this->api($user)->get('user/orgs', ['limit' => 50])->throw()->json())
            ->map(fn ($organization) => Str::lower($organization['username'] ?? ''))
            ->all();
    }

    private function api(SocialiteUser $user): PendingRequest
    {
        return Http::baseUrl(config('services.gitea.instance_uri').'api/v1')->acceptJson()->withToken($user->token, 'token')->timeout(10);
    }
}
