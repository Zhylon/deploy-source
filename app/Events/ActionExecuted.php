<?php

namespace App\Events;

use App\Models\Execution;
use Illuminate\Foundation\Events\Dispatchable;

class ActionExecuted
{
    use Dispatchable;

    public function __construct(public readonly Execution $execution) {}
}
