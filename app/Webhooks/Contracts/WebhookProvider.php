<?php

namespace App\Webhooks\Contracts;

use App\Models\Webhook;
use App\Webhooks\PushData;
use Illuminate\Http\Request;

interface WebhookProvider
{
    /**
     * Check that the request was sent by the provider and belongs to the webhook.
     */
    public function verify(Request $request, Webhook $webhook): bool;

    /**
     * The name of the event as used by the provider.
     */
    public function event(Request $request): string;

    /**
     * Whether the provider only wants to test the connection.
     */
    public function isPing(Request $request): bool;

    /**
     * The branches that were pushed. Empty for all other events and for deleted branches.
     *
     * @return array<int, PushData>
     */
    public function toPushes(Request $request): array;
}
