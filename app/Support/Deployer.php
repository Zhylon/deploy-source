<?php

namespace App\Support;

use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class Deployer
{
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
}
