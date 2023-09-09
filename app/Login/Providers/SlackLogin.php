<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

class SlackLogin extends LoginProvider
{
    /**
     * Preselect the workspace on the authorization page.
     */
    protected function parameters(): array
    {
        $teams = $this->list('allowed_teams');

        return count($teams) === 1 ? ['team' => Str::upper($teams[0])] : [];
    }

    /**
     * Everybody can create a workspace and manage the addresses of its members. Addresses are
     * only trustworthy if they come from an allowed workspace.
     */
    protected function hasVerifiedEmail(SocialiteUser $user): bool
    {
        return in_array(Str::lower((string) data_get($user->getRaw(), 'team.id')), $this->list('allowed_teams'), true);
    }

    protected function restrictions(): array
    {
        return [$this->hasVerifiedEmail(...)];
    }
}
