<?php

namespace App\Events;

use App\Models\Execution;
use Illuminate\Foundation\Events\Dispatchable;

class ActionStarted
{
    use Dispatchable;

    public function __construct(public readonly Execution $execution) {}
}
