<?php

namespace App\Support;

use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class Deployer
{
    public static function getSources(): Collection
    {
        return self::getArrayFromConfig('deployment.sources');
    }

    /**
     * Maps branch names to the script that is executed when a push arrives.
     */
    public static function getWebhookSources(): Collection
    {
        return self::getArrayFromConfig('deployment.webhook_sources')
            ->reject(fn ($script, $branch) => 'null' == $branch || '' == $script);
    }

    public static function getScripts(): Collection
    {
        return self::getArrayFromConfig('deployment.scripts');
    }

    private static function getArrayFromConfig($conf): Collection
    {
        // Only the first colon separates key and value, so commands may contain colons.
        return collect(explode(';', (string) config($conf)))
            ->map(fn ($item) => explode(':', $item, 2))
            ->filter(fn ($item) => 2 == count($item))
            ->mapWithKeys(fn ($item) => [trim($item[0]) => trim($item[1])]);
    }

    public static function deploy(string $env): bool
    {
        $script = self::getScripts()->get($env);
        if (! self::canDeploy() || ! $script) {
            return false;
        }

        return self::executeScript($script);
    }

    /**
     * Execute a configured script on behalf of a webhook. The weekday limitation only applies to users.
     */
    public static function runAction(string $action): bool
    {
        $script = self::getScripts()->get($action);

        return $script && self::executeScript($script);
    }

    public static function deployBranch(string $branch): bool
    {
        $script = self::getWebhookSources()->get($branch);

        return $script && self::executeScript($script);
    }

    private static function executeScript(string $script): bool
    {
        $process = app(ScriptRunner::class)->run($script);

        Log::channel(config('deployment.logging_channel'))
            ->info("Executed Script ... $script ... returned: ".trim($process->getOutput().$process->getErrorOutput()));

        return $process->isSuccessful();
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
