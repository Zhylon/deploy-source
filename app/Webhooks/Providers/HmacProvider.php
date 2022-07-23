<?php

namespace App\Webhooks\Providers;

use App\Webhooks\Contracts\WebhookProvider;
use Illuminate\Http\Request;

/**
 * Base class for providers that sign the raw request body with the secret.
 */
abstract class HmacProvider implements WebhookProvider
{
    protected function verifySignature(Request $request, string $secret, string $header, string $algorithm = 'sha256', string $prefix = ''): bool
    {
        $given = (string) $request->header($header);

        if ('' === $secret || '' === $given) {
            return false;
        }

        return hash_equals($prefix.hash_hmac($algorithm, $request->getContent(), $secret), $given);
    }
}
