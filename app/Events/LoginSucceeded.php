<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class LoginSucceeded
{
    use Dispatchable;

    public function __construct(public readonly User $user, public readonly string $provider, public readonly ?string $ip) {}
}
