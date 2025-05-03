<?php

namespace App\Events;

use App\Enums\ActivityType;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * An admin changed the permissions of a user. The actor is unknown if the change was made on the command line.
 */
class UserChanged
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $changes
     */
    public function __construct(
        public readonly User $user,
        public readonly ActivityType $type,
        public readonly ?User $actor,
        public readonly array $changes = [],
    ) {}
}
