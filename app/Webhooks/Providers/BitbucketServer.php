<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use App\Webhooks\PushData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Bitbucket Server and Data Center, the payload differs from Bitbucket Cloud.
 *
 * @see https://confluence.atlassian.com/bitbucketserver/event-payload-938025882.html
 */
class BitbucketServer extends HmacProvider
{
    public function verify(Request $request, Webhook $webhook): bool
    {
        return $this->verifySignature($request, $webhook->secret, 'X-Hub-Signature', 'sha256', 'sha256=');
    }

    public function event(Request $request): string
    {
        return (string) $request->header('X-Event-Key');
    }

    public function isPing(Request $request): bool
    {
        return $this->event($request) === 'diagnostics:ping';
    }

    public function toPushes(Request $request): array
    {
        if ($this->event($request) !== 'repo:refs_changed') {
            return [];
        }

        // Newer versions describe the latest commit of the push.
        $commit = $request->json('toCommit');

        return collect($request->json('changes'))
            ->filter(fn ($change): bool => data_get($change, 'ref.type') === 'BRANCH' && data_get($change, 'type') !== 'DELETE')
            ->map(fn ($change): PushData => new PushData(
                event: 'repo:refs_changed',
                repository: Str::lower($request->json('repository.project.key').'/'.$request->json('repository.slug')),
                branch: (string) data_get($change, 'ref.displayId'),
                commit: (string) data_get($change, 'toHash'),
                message: data_get($commit, 'id') === data_get($change, 'toHash') ? trim((string) data_get($commit, 'message')) : '',
                author: trim($request->json('actor.displayName').' <'.$request->json('actor.emailAddress').'>'),
            ))
            ->values()
            ->all();
    }
}
