<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class Bitbucket
{
    const ENDPOINT = 'https://api.bitbucket.org/2.0/repositories';

    public static function getCommits(int $page): Collection
    {
        $commits = Cache::get('commits'.$page);

        if (! $commits instanceof Collection) {
            $commits = self::fetchCommits($page);

            // Failed requests are not cached.
            if ($commits->isNotEmpty()) {
                Cache::put('commits'.$page, $commits, (int) config('deployment.cache.commits'));
            }
        }

        return $commits;
    }

    private static function fetchCommits(int $page): Collection
    {
        try {
            $response = Http::acceptJson()
                ->withBasicAuth((string) config('deployment.repository.auth_username'), (string) config('deployment.repository.auth_password'))
                ->get(self::getPath($page))->object();
        } catch (ConnectionException $exception) {
            // The other parts of the page do not need Bitbucket.
            report($exception);

            return collect();
        }

        return collect($response->values ?? []);
    }

    private static function getPath(int $page): string
    {
        $username = config('deployment.repository.username');
        $repo = config('deployment.repository.reponame');
        $branch = config('deployment.repository.base_branch');
        $pagelen = config('deployment.repository.pagelen');

        return self::ENDPOINT."/$username/$repo/commits/?include=$branch&pagelen=$pagelen&page=$page";
    }
}
