<?php

namespace App\Support;

use Exception;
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

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getCommits(int $page): array
    {
        $deployed = self::getRemoteVersion();

        return Bitbucket::getCommits($page)->map(fn ($commit): array => [
            'sha' => $commit->hash,
            'message' => trim($commit->message),
            'author' => $commit->author->user->display_name ?? $commit->author->raw,
            'date' => $commit->date,
            'url' => $commit->links->html->href,
            'merge' => count($commit->parents) > 1,
            'deployed' => $deployed !== '' && str_starts_with($commit->hash, $deployed),
        ])->values()->all();
    }
}
