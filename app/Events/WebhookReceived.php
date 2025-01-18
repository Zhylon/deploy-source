<?php

namespace App\Events;

use App\Models\Webhook;
use App\Webhooks\PushData;
use Illuminate\Foundation\Events\Dispatchable;

class WebhookReceived
{
    use Dispatchable;

    public function __construct(public readonly Webhook $webhook, public readonly PushData $push) {}
}
