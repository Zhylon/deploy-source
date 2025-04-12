<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Models\Webhook;

/**
 * Webhooks execute actions and contain secrets, they are only managed by admins.
 */
class WebhookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function view(User $user, Webhook $webhook): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function update(User $user, Webhook $webhook): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function delete(User $user, Webhook $webhook): bool
    {
        return $user->hasRole(Role::Admin);
    }
}
