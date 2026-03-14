<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ActivityLog $log): bool
    {
        return true;
    }

    public function export(User $user): bool
    {
        return $user->hasRole(Role::Admin, Role::Developer);
    }
}
