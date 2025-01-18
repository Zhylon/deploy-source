<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

class LoginRejected
{
    use Dispatchable;

    public function __construct(public readonly string $provider, public readonly ?string $email, public readonly ?string $ip) {}
}
