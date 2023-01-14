<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class Bitbucket
{
    const ENDPOINT = 'https://api.bitbucket.org/2.0/repositories';

    public static function getCommits(): Collection
    {
        $page = Deployer::currentPage();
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
        $response = Http::acceptJson()
            ->withBasicAuth((string) config('deployment.repository.auth_username'), (string) config('deployment.repository.auth_password'))
            ->get(self::getPath($page))->object();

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
