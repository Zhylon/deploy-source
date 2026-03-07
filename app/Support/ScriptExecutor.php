<?php

namespace App\Support;

use App\Enums\ExecutionStatus;
use App\Enums\ScriptType;
use App\Events\ActionExecuted;
use App\Events\ActionStarted;
use App\Jobs\ExecuteScript;
use App\Models\Execution;
use App\Models\Script;
use App\Models\User;
use App\Models\Webhook;
use App\Webhooks\PushData;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Executes the scripts of the database and records the result. The permissions have to be checked
 * by the caller, see ScriptPolicy::execute().
 */
class ScriptExecutor
{
    public function __construct(private readonly ScriptRunner $runner) {}

    public function queue(Script $script, ?User $user = null, ?Webhook $webhook = null, ?PushData $push = null): Execution
    {
        $execution = Execution::create([
            'action' => $script->name,
            'user_id' => $user?->id,
            'webhook_id' => $webhook?->id,
            // Scripts usually check out the head of the branch, which is the latest known push.
            'commit' => $push ? $push->toCommit() : TargetStatus::latestSource($script->name)?->last_push,
            'status' => ExecutionStatus::Queued,
            'started_at' => now(),
        ]);

        ExecuteScript::dispatch($script, $execution);

        return $execution;
    }

    public function run(Script $script, Execution $execution): void
    {
        $execution->update(['status' => ExecutionStatus::Running, 'started_at' => now()]);
        ActionStarted::dispatch($execution);

        $recorder = new OutputRecorder($execution);
        $exitCode = null;

        try {
            $exitCode = $script->type === ScriptType::Flag
                ? $this->createFlag($script, $execution, $recorder)
                : $this->runner->run($script, $recorder->append(...))->getExitCode();
        } catch (Throwable $exception) {
            // The command does not exist, is invalid or exceeded the time limit.
            $recorder->append("\n".$exception->getMessage()."\n");
        }

        $recorder->finish();
        $execution->finish($exitCode === 0, $exitCode);

        Log::channel(config('deployment.logging_channel'))->log($exitCode === 0 ? 'info' : 'error', "Executed script \"$script->name\"", [
            'execution' => $execution->id, 'exit_code' => $exitCode, 'output' => $execution->output,
        ]);
        ActionExecuted::dispatch($execution);
    }

    private function createFlag(Script $script, Execution $execution, OutputRecorder $recorder): int
    {
        $path = (string) $script->flag_path;
        if (file_exists($path)) {
            $recorder->append("The flag $path already exists, the previous request has not been processed yet.\n");

            return 0;
        }

        $content = json_encode(['script' => $script->name, 'execution' => $execution->id, 'commit' => $execution->commit['sha'] ?? null, 'created_at' => now()->toIso8601String()]);
        $created = is_writable(dirname($path)) && file_put_contents($path, $content."\n") !== false;
        $recorder->append($created ? "Created the flag $path.\n" : "The flag $path can not be created, check the permissions of the directory.\n");

        return $created ? 0 : 1;
    }
}
