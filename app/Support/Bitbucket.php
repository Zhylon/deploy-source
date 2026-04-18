<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class Bitbucket
{
    const ENDPOINT = 'https://api.bitbucket.org/2.0/repositories';

    /**
     * The cache only contains arrays, objects can not be restored from it.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getCommits(int $page): array
    {
        $commits = Cache::get('commits'.$page);

        if (! is_array($commits)) {
            $commits = self::fetchCommits($page);

            // Failed requests are not cached.
            if ($commits !== []) {
                Cache::put('commits'.$page, $commits, (int) config('deployment.cache.commits'));
            }
        }

        return $commits;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function fetchCommits(int $page): array
    {
        try {
            $commits = Http::acceptJson()
                ->withBasicAuth((string) config('deployment.repository.auth_username'), (string) config('deployment.repository.auth_password'))
                ->get(self::getPath($page))->json('values');
        } catch (ConnectionException $exception) {
            // The other parts of the page do not need Bitbucket.
            report($exception);

            return [];
        }

        return is_array($commits) ? $commits : [];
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
