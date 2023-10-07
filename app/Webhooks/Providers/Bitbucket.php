<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use App\Webhooks\Contracts\WebhookProvider;
use App\Webhooks\PushData;
use Illuminate\Http\Request;

/**
 * Bitbucket Cloud.
 *
 * Bitbucket Cloud does not sign its webhooks, the secret is part of the URL.
 *
 * @see https://support.atlassian.com/bitbucket-cloud/docs/event-payloads/
 */
class Bitbucket implements WebhookProvider
{
    public function verify(Request $request, Webhook $webhook): bool
    {
        $given = $request->query('secret');

        return is_string($given) && $webhook->secret !== '' && hash_equals($webhook->secret, $given);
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
        if ($this->event($request) !== 'repo:push') {
            return [];
        }

        return collect($request->json('push.changes'))
            ->filter(fn ($change) => data_get($change, 'new.type') === 'branch')
            ->map(fn ($change) => new PushData(
                event: 'repo:push',
                repository: (string) $request->json('repository.full_name'),
                branch: (string) data_get($change, 'new.name'),
                commit: (string) data_get($change, 'new.target.hash'),
                message: trim((string) data_get($change, 'new.target.message')),
                author: (string) data_get($change, 'new.target.author.raw'),
            ))
            ->values()
            ->all();
    }
}
