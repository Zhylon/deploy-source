<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use Illuminate\Http\Request;

/**
 * @see https://docs.github.com/en/developers/webhooks-and-events/webhooks/securing-your-webhooks
 */
class GitHub extends HmacProvider
{
    use MapsRefPushes;

    public function verify(Request $request, Webhook $webhook): bool
    {
        if (! $request->hasHeader('X-Hub-Signature-256') && config('webhooks.github.allow_sha1')) {
            return $this->verifySignature($request, $webhook->secret, 'X-Hub-Signature', 'sha1', 'sha1=');
        }

        return $this->verifySignature($request, $webhook->secret, 'X-Hub-Signature-256', 'sha256', 'sha256=');
    }

    public function event(Request $request): string
    {
        return (string) $request->header('X-GitHub-Event');
    }

    public function isPing(Request $request): bool
    {
        return $this->event($request) === 'ping';
    }
}
