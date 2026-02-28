<?php

namespace App\Events;

use App\Enums\ActivityType;
use App\Models\Script;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class ScriptChanged
{
    use Dispatchable;

    /**
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     */
    public function __construct(
        public readonly Script $script,
        public readonly ActivityType $type,
        public readonly ?User $actor,
        public readonly array $changes = [],
    ) {}
}
