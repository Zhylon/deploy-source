<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use App\Webhooks\Contracts\WebhookProvider;
use App\Webhooks\PushData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Service hook "Code pushed". Azure DevOps does not sign the request, the secret is either
 * the password of the basic authentication or the value of the header "X-Webhook-Secret".
 *
 * @see https://learn.microsoft.com/en-us/azure/devops/service-hooks/events?view=azure-devops#git.push
 */
class AzureDevOps implements WebhookProvider
{
    public function verify(Request $request, Webhook $webhook): bool
    {
        $given = $request->header('X-Webhook-Secret') ?? $request->getPassword();

        return $webhook->secret !== '' && hash_equals($webhook->secret, (string) $given);
    }

    public function event(Request $request): string
    {
        return (string) $request->json('eventType');
    }

    /**
     * The button "Test" sends a regular event with sample data.
     */
    public function isPing(Request $request): bool
    {
        return false;
    }

    public function toPushes(Request $request): array
    {
        if ($this->event($request) !== 'git.push') {
            return [];
        }

        $commits = collect($request->json('resource.commits'));

        return collect($request->json('resource.refUpdates'))
            ->filter(fn ($update): bool => Str::startsWith((string) data_get($update, 'name'), 'refs/heads/')
                && trim((string) data_get($update, 'newObjectId'), '0') !== '')
            ->map(function ($update) use ($request, $commits): PushData {
                $commit = $commits->firstWhere('commitId', data_get($update, 'newObjectId'));

                return new PushData(
                    event: 'git.push',
                    repository: $request->json('resource.repository.project.name').'/'.$request->json('resource.repository.name'),
                    branch: Str::after(data_get($update, 'name'), 'refs/heads/'),
                    commit: data_get($update, 'newObjectId'),
                    message: trim((string) data_get($commit, 'comment')),
                    author: $commit ? trim(data_get($commit, 'author.name').' <'.data_get($commit, 'author.email').'>') : '',
                );
            })
            ->values()
            ->all();
    }
}
