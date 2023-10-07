<?php

namespace App\Webhooks\Providers;

use App\Webhooks\PushData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Maps the push payload introduced by GitHub, which describes exactly one ref.
 */
trait MapsRefPushes
{
    public function toPushes(Request $request): array
    {
        $ref = (string) $request->json('ref');
        $commit = (string) $request->json('after');

        // Tags and deleted branches do not trigger a deployment.
        if ($this->event($request) !== $this->pushEvent() || ! Str::startsWith($ref, 'refs/heads/') || trim($commit, '0') === '') {
            return [];
        }

        $head = $request->json('head_commit')
            ?? collect($request->json('commits'))->firstWhere('id', $commit)
            ?? [];

        return [new PushData(
            event: 'push',
            repository: (string) $request->json($this->repositoryKey()),
            branch: Str::after($ref, 'refs/heads/'),
            commit: $commit,
            message: trim((string) data_get($head, 'message')),
            author: $this->formatAuthor((string) data_get($head, 'author.name'), (string) data_get($head, 'author.email')),
        )];
    }

    protected function pushEvent(): string
    {
        return 'push';
    }

    protected function repositoryKey(): string
    {
        return 'repository.full_name';
    }

    private function formatAuthor(string $name, string $email): string
    {
        return $email === '' ? $name : trim("$name <$email>");
    }
}
