<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use App\Webhooks\Contracts\WebhookProvider;
use App\Webhooks\PushData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * SourceHut signs all webhooks with its own key instead of a shared secret. The payload is the
 * result of the GraphQL query of the subscription, see the README for the expected query.
 *
 * @see https://man.sr.ht/graphql.md#webhooks
 */
class SourceHut implements WebhookProvider
{
    /**
     * Every SourceHut user can send correctly signed requests to this URL. Therefore the secret
     * is part of the URL as well.
     */
    public function verify(Request $request, Webhook $webhook): bool
    {
        $secret = $request->query('secret');

        return is_string($secret)
            && $webhook->secret !== ''
            && hash_equals($webhook->secret, $secret)
            && $this->hasValidSignature($request);
    }

    public function event(Request $request): string
    {
        return (string) $request->json('data.webhook.event');
    }

    public function isPing(Request $request): bool
    {
        return false;
    }

    public function toPushes(Request $request): array
    {
        if ($this->event($request) !== 'GIT_POST_RECEIVE') {
            return [];
        }

        $repository = $request->json('data.webhook.repository');

        return collect($request->json('data.webhook.updates'))
            ->filter(fn ($update): bool => Str::startsWith((string) data_get($update, 'ref.name'), 'refs/heads/') && data_get($update, 'new.id'))
            ->map(fn ($update): PushData => new PushData(
                event: 'GIT_POST_RECEIVE',
                repository: data_get($repository, 'owner.canonicalName').'/'.data_get($repository, 'name'),
                branch: Str::after(data_get($update, 'ref.name'), 'refs/heads/'),
                commit: (string) data_get($update, 'new.id'),
                message: trim((string) data_get($update, 'new.message')),
                author: data_get($update, 'new.author.name').' <'.data_get($update, 'new.author.email').'>',
            ))
            ->values()
            ->all();
    }

    private function hasValidSignature(Request $request): bool
    {
        $signature = base64_decode((string) $request->header('X-Payload-Signature'), true);
        $key = base64_decode((string) config('webhooks.sourcehut.public_key'), true);

        if (! $signature || ! $key || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }

        return sodium_crypto_sign_verify_detached($signature, $request->getContent().$request->header('X-Payload-Nonce'), $key);
    }
}
