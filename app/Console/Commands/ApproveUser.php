<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ApproveUser extends Command
{
    protected $signature = 'user:approve {email} {--revoke : Withdraw the approval}';

    protected $description = 'Allow a pending user to use the application';

    public function handle(): int
    {
        $user = User::firstWhere('email', Str::lower($this->argument('email')));
        if (! $user) {
            $this->error('There is no user with this email address.');

            return self::FAILURE;
        }

        $user->forceFill(['approved_at' => $this->option('revoke') ? null : now()])->save();
        $this->info($this->option('revoke') ? 'Approval withdrawn.' : 'User approved.');

        return self::SUCCESS;
    }
}
