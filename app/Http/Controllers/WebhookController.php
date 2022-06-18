<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWebhookPush;
use App\Models\Webhook;
use App\Support\Deployer;
use App\Webhooks\WebhookManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class WebhookController
{
    public function handle(Request $request, WebhookManager $manager, string $provider, int $webhook): JsonResponse
    {
        abort_unless(array_key_exists($provider, $manager->providers()), 404);

        $webhook = Webhook::where(['provider' => $provider, 'active' => true])->findOrFail($webhook);
        $driver = $manager->driver($provider);

        if (! $driver->verify($request, $webhook)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        if ($driver->isPing($request)) {
            return response()->json(['message' => 'pong']);
        }

        // One delivery triggers the action once, even if several matching branches were pushed.
        $push = collect($driver->toPushes($request))->first(fn ($push) => $webhook->matches($push));
        if (! $push) {
            return response()->json(['message' => 'Ignored'], 202);
        }

        ProcessWebhookPush::dispatch($webhook, $push);

        return response()->json(['message' => 'Accepted'], 202);
    }

    /**
     * @deprecated 2.3.0 Create a webhook with the "bitbucket" provider. Will be removed in the next major version.
     */
    public function bitbucket(Request $request): Response
    {
        $expected = (string) config('deployment.webhook_secret');
        $given = $request->input('secret');

        if ('' === $expected || ! is_string($given) || ! hash_equals($expected, $given)) {
            return response()->json(['error' => 'Invalid secret'], 403);
        }

        $changes = $request->input('push.changes');
        collect(is_array($changes) ? $changes : [])
            ->map(fn ($change) => data_get($change, 'new.name'))
            ->filter(fn ($branch) => is_string($branch) && '' !== $branch)
            ->unique()
            ->each(fn (string $branch) => Deployer::deployBranch($branch));

        return response('');
    }
}
