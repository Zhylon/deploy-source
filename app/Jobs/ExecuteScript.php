<?php

namespace App\Jobs;

use App\Models\Execution;
use App\Models\Script;
use App\Support\ScriptExecutor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExecuteScript implements ShouldQueue
{
    use Queueable;

    /**
     * A deployment must not be repeated automatically.
     */
    public int $tries = 1;

    public int $timeout;

    public function __construct(public Script $script, public Execution $execution)
    {
        // The script is stopped by its own timeout first.
        $this->timeout = (int) config('deployment.script_timeout') + 30;
    }

    public function handle(ScriptExecutor $executor): void
    {
        $executor->run($this->script, $this->execution);
    }

    /**
     * The worker was stopped or the script was deleted in the meantime.
     */
    public function failed(): void
    {
        $execution = $this->execution->fresh();
        if ($execution && ! $execution->status->isFinished()) {
            $execution->finish(false);
        }
    }
}
