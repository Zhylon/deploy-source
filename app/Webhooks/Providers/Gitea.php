<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use Illuminate\Http\Request;

/**
 * @see https://docs.gitea.io/en-us/webhooks/
 */
class Gitea extends HmacProvider
{
    use MapsRefPushes;

    protected string $header = 'Gitea';

    public function verify(Request $request, Webhook $webhook): bool
    {
        return $this->verifySignature($request, $webhook->secret, "X-$this->header-Signature");
    }

    public function event(Request $request): string
    {
        return (string) $request->header("X-$this->header-Event");
    }

    /**
     * Gitea tests a webhook with a regular push event.
     */
    public function isPing(Request $request): bool
    {
        return false;
    }
}
