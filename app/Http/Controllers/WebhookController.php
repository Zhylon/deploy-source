<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWebhookPush;
use App\Models\Webhook;
use App\Webhooks\WebhookManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
