<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use Illuminate\Http\Request;

/**
 * Forgejo sends its own headers since version 1.19, older versions only send those of Gitea.
 *
 * @see https://forgejo.org/docs/latest/user/webhooks/
 */
class Forgejo extends Gitea
{
    protected string $header = 'Forgejo';

    public function verify(Request $request, Webhook $webhook): bool
    {
        $header = $request->hasHeader('X-Forgejo-Signature') ? 'X-Forgejo-Signature' : 'X-Gitea-Signature';

        return $this->verifySignature($request, $webhook->secret, $header);
    }

    public function event(Request $request): string
    {
        return parent::event($request) ?: (string) $request->header('X-Gitea-Event');
    }
}
