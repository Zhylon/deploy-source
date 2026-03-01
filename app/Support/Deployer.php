<?php

namespace App\Support;

use App\Enums\ExecutionStatus;
use App\Events\ActionExecuted;
use App\Events\ActionStarted;
use App\Models\Execution;
use App\Models\Webhook;
use App\Webhooks\PushData;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessTimedOutException;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class Deployer
{
    public static function getSources(): Collection
    {
        return self::getArrayFromConfig('deployment.sources');
    }

    public static function getScripts(): Collection
    {
        return self::getArrayFromConfig('deployment.scripts');
    }

    public static function getDescriptions(): Collection
    {
        return self::getArrayFromConfig('deployment.descriptions');
    }

    /**
     * The environments that have a script, prepared for the user interface.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getActions(): array
    {
        $scripts = self::getScripts();
        $descriptions = self::getDescriptions();

        return self::getSources()
            ->filter(fn ($label, $key) => $scripts->has($key))
            ->map(fn ($label, $key) => [
                'key' => (string) $key,
                'label' => $label,
                'description' => $descriptions->get($key, ''),
                'critical' => self::isCritical((string) $key),
            ])
            ->values()
            ->all();
    }

    private static function getArrayFromConfig($conf): Collection
    {
        // Only the first colon separates key and value, so commands may contain colons.
        return collect(explode(';', (string) config($conf)))
            ->map(fn ($item) => explode(':', $item, 2))
            ->filter(fn ($item) => count($item) == 2)
            ->mapWithKeys(fn ($item) => [trim($item[0]) => trim($item[1])]);
    }

    /**
     * Critical actions require a recent login.
     */
    public static function isCritical(string $action): bool
    {
        return in_array($action, array_map('trim', explode(',', (string) config('deployment.critical_actions'))), true);
    }

    public static function deploy(string $env): bool
    {
        $script = self::getScripts()->get($env);
        if (! self::canDeploy() || ! $script) {
            return false;
        }

        return self::executeScript($env, $script, [
            'user_id' => Auth::id(),
            // Scripts usually check out the head of the branch, which is the latest known push.
            'commit' => TargetStatus::latestSource($env)?->last_push,
        ]);
    }

    /**
     * Execute a configured script on behalf of a webhook. The weekday limitation only applies to users.
     */
    public static function runAction(string $action, ?Webhook $webhook = null, ?PushData $push = null): bool
    {
        $script = self::getScripts()->get($action);

        return $script && self::executeScript($action, $script, ['webhook_id' => $webhook?->id, 'commit' => $push?->toCommit()]);
    }

    /**
     * @param  array<string, mixed>  $trigger
     */
    private static function executeScript(string $action, string $script, array $trigger): bool
    {
        $execution = Execution::create(['action' => $action, 'status' => ExecutionStatus::Running, 'started_at' => now()] + $trigger);
        ActionStarted::dispatch($execution);
        $recorder = new OutputRecorder($execution);
        $successful = false;
        $exitCode = null;

        try {
            $process = app(ScriptRunner::class)->run($script, $recorder->append(...));
            $successful = $process->isSuccessful();
            $exitCode = $process->getExitCode();

            Log::channel(config('deployment.logging_channel'))
                ->info("Executed Script ... $script ... returned: ".trim($process->getOutput().$process->getErrorOutput()));
        } catch (ProcessTimedOutException $exception) {
            Log::channel(config('deployment.logging_channel'))->error($exception->getMessage());
            $recorder->append("\n".$exception->getMessage());
        } finally {
            $recorder->finish();
            $execution->finish($successful, $exitCode);
            ActionExecuted::dispatch($execution);
        }

        return $successful;
    }

    public static function logo(): string
    {
        return asset((string) config('deployment.app_logo'));
    }

    public static function currentPage(): int
    {
        if (is_numeric(request()->get('page'))) {
            return (int) request()->get('page');
        }

        return 1;
    }

    public static function getRemoteVersion(): string
    {
        return Cache::get('prodCommit', function () {
            $currentCommit = '';

            try {
                $response = Http::acceptJson()->get(config('deployment.remote_version_url'))->json();
                if (isset($response['commit'])) {
                    $currentCommit = $response['commit'];
                }
            } catch (Exception $exception) {
                // Ooops....
            }

            Cache::put('prodCommit', $currentCommit, config('deployment.cache.remote_version'));

            return $currentCommit;
        });
    }

    public static function getCommits(): Collection
    {
        return Bitbucket::getCommits();
    }

    public static function canDeploy(): bool
    {
        $conf = self::allowedDays();
        $now = Carbon::now()->format('D');

        return $conf->filter(fn ($val) => strtolower(trim($val)) == strtolower($now))->count() > 0;
    }

    public static function allowedDays(): Collection
    {
        return collect(explode(',', config('deployment.deploy_limitation')));
    }
}
