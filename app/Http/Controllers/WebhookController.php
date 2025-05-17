<?php

namespace App\Http\Controllers;

use App\Enums\DeliveryStatus;
use App\Events\WebhookReceived;
use App\Events\WebhookRejected;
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
            // Nothing of an unverified request is stored.
            $webhook->recordDelivery(DeliveryStatus::Rejected);
            WebhookRejected::dispatch($webhook, $request->ip());

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $event = $driver->event($request);
        if ($driver->isPing($request)) {
            $webhook->recordDelivery(DeliveryStatus::Ping, $event);

            return response()->json(['message' => 'pong']);
        }

        // One delivery triggers the action once, even if several matching branches were pushed.
        $pushes = collect($driver->toPushes($request));
        $push = $pushes->first(fn ($push) => $webhook->matches($push));
        if (! $push) {
            $webhook->recordDelivery(DeliveryStatus::Ignored, $event, $pushes->first());

            return response()->json(['message' => 'Ignored'], 202);
        }

        $webhook->recordDelivery(DeliveryStatus::Accepted, $event, $push);
        $webhook->update(['last_push' => $push->toCommit(), 'last_push_at' => now()]);
        WebhookReceived::dispatch($webhook, $push);
        ProcessWebhookPush::dispatch($webhook, $push);

        return response()->json(['message' => 'Accepted'], 202);
    }
}
