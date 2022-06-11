<?php

namespace App\Webhooks;

use Illuminate\Support\Manager;
use InvalidArgumentException;

/**
 * @method \App\Webhooks\Contracts\WebhookProvider driver(string|null $driver = null)
 */
class WebhookManager extends Manager
{
    /**
     * The providers a webhook can be created for.
     *
     * @return array<string, string>
     */
    public function providers(): array
    {
        return config('webhooks.providers');
    }

    public function getDefaultDriver()
    {
        throw new InvalidArgumentException('No webhook provider was specified.');
    }
}
