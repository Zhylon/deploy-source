<?php

namespace Tests\Feature\Webhooks;

class GogsTest extends GiteaTest
{
    protected string $provider = 'gogs';

    protected string $header = 'Gogs';

    protected string $commit = '5ac5be3e4f0b0e4e2cb3e4b1c7e6f2f0a4e6a9d1';

    public function test_the_signature_of_gitea_is_rejected(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, ['X-Gitea-Event' => 'push', 'X-Gitea-Signature' => hash_hmac('sha256', $body, 'secret')])->assertForbidden();
    }
}
