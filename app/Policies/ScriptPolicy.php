<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Script;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Only admins manage the scripts. Who may execute a script depends on its settings.
 */
class ScriptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function view(User $user, Script $script): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function update(User $user, Script $script): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function delete(User $user, Script $script): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function restore(User $user, Script $script): bool
    {
        return $user->hasRole(Role::Admin);
    }

    public function reorder(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    /**
     * The message is shown to the user as reason why the script is locked.
     */
    public function execute(User $user, Script $script): Response
    {
        return match (true) {
            ! $script->allowed_roles->includes($user->role) => Response::deny(__('Your role may not execute this script')),
            ! $script->is_active || $script->trashed() => Response::deny(__('Disabled')),
            ! $script->isAllowedOn(now()) => Response::deny(__('Locked on :days', ['days' => __(now()->setTimezone((string) config('app.timezone'))->format('l').'s')])),
            default => Response::allow(),
        };
    }
}
