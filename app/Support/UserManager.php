<?php

namespace App\Support;

use App\Enums\ActivityType;
use App\Enums\Role;
use App\Events\UserChanged;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes the permissions of users and makes sure that there is always an active admin.
 */
class UserManager
{
    public function changeRole(User $user, Role $role): void
    {
        $previous = $user->role;
        if ($previous === $role) {
            return;
        }

        $this->update($user, function (User $user) use ($role): void {
            $user->role = $role;
        });
        $this->dispatch($user, ActivityType::RoleChanged, ['from' => $previous->value, 'to' => $role->value]);
    }

    public function deactivate(User $user): void
    {
        if ($user->deactivated_at) {
            return;
        }

        $this->update($user, function (User $user): void {
            $user->deactivated_at = now();
        });
        $this->dispatch($user, ActivityType::UserDeactivated);
    }

    /**
     * Also approves users that are still waiting for it.
     */
    public function activate(User $user): void
    {
        if ($user->isActive()) {
            return;
        }

        $user->deactivated_at = null;
        $user->approved_at ??= now();
        $user->save();
        $this->dispatch($user, ActivityType::UserActivated);
    }

    /**
     * @param  Closure(User): void  $change
     */
    private function update(User $user, Closure $change): void
    {
        DB::transaction(function () use ($user, $change): void {
            // The lock prevents that two admins remove each other at the same time.
            $admins = User::active()->where('role', Role::Admin)->lockForUpdate()->pluck('id')->all();
            $change($user);

            if ($admins === [$user->id] && ! ($user->isActive() && $user->hasRole(Role::Admin))) {
                $user->refresh();

                throw ValidationException::withMessages(['user' => __('The last admin can not be removed.')]);
            }

            $user->save();
        });
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function dispatch(User $user, ActivityType $type, array $changes = []): void
    {
        UserChanged::dispatch($user, $type, Auth::user(), $changes);
    }
}
