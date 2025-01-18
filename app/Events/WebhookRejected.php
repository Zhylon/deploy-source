<?php

namespace App\Events;

use App\Models\Webhook;
use Illuminate\Foundation\Events\Dispatchable;

class WebhookRejected
{
    use Dispatchable;

    public function __construct(public readonly Webhook $webhook, public readonly ?string $ip) {}
}
