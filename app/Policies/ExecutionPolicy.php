<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Execution;
use App\Models\User;

class ExecutionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Execution $execution): bool
    {
        return true;
    }

    /**
     * Execute an action.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Developer);
    }
}
