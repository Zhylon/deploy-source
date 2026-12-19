<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use App\Webhooks\PushData;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Configurable driver for services that sign the raw request body with a shared secret.
 */
class Generic extends HmacProvider
{
    private const array ALGORITHMS = ['sha1', 'sha256', 'sha512'];

    public function verify(Request $request, Webhook $webhook): bool
    {
        $algorithm = strtolower((string) config('webhooks.generic.algorithm'));

        return in_array($algorithm, self::ALGORITHMS, true)
            && $this->verifySignature($request, $webhook->secret, (string) config('webhooks.generic.header'), $algorithm, (string) config('webhooks.generic.prefix'));
    }

    public function event(Request $request): string
    {
        return 'push';
    }

    public function isPing(Request $request): bool
    {
        return false;
    }

    public function toPushes(Request $request): array
    {
        $ref = $this->value($request, 'branch');
        $commit = $this->value($request, 'commit');

        // Without a branch it is not a push, tags and deleted branches do not trigger a deployment.
        if ($ref === '' || Str::startsWith($ref, 'refs/tags/') || ($commit !== '' && trim($commit, '0') === '')) {
            return [];
        }

        return [new PushData(
            event: 'push',
            repository: $this->value($request, 'repository'),
            branch: Str::after($ref, 'refs/heads/'),
            commit: $commit,
            message: '',
            author: '',
        )];
    }

    private function value(Request $request, string $key): string
    {
        $value = $request->json((string) config("webhooks.generic.$key"));

        return is_scalar($value) ? (string) $value : '';
    }
}
