<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\UserManager;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ChangeRole extends Command
{
    protected $signature = 'user:role {email : The email address of the user} {role : admin, developer or reader}';

    protected $description = 'Change the role of a user';

    public function handle(UserManager $manager): int
    {
        $user = User::firstWhere('email', strtolower($this->argument('email')));
        $role = Role::tryFrom($this->argument('role'));

        if (! $user || ! $role) {
            $this->error($user ? 'The role has to be admin, developer or reader.' : 'There is no user with this email address. The user has to sign in once.');

            return self::FAILURE;
        }

        try {
            $manager->changeRole($user, $role);
        } catch (ValidationException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("$user->name is now $role->value.");

        return self::SUCCESS;
    }
}
