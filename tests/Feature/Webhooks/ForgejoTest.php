<?php

namespace Tests\Feature\Webhooks;

class ForgejoTest extends GiteaTest
{
    protected string $provider = 'forgejo';

    protected string $header = 'Forgejo';

    protected string $commit = 'c3d0be41ecbe669545ee3e94d31ed9a4bc91ee3c';

    public function test_the_headers_of_gitea_are_accepted_as_fallback(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, ['X-Gitea-Event' => 'push', 'X-Gitea-Signature' => hash_hmac('sha256', $body, 'secret')])->assertStatus(202);

        $this->assertPushed($this->commit);
    }

    public function test_an_invalid_signature_is_not_replaced_by_the_fallback(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, [
            'X-Forgejo-Event' => 'push',
            'X-Forgejo-Signature' => hash_hmac('sha256', $body, 'wrong'),
            'X-Gitea-Signature' => hash_hmac('sha256', $body, 'secret'),
        ])->assertForbidden();
    }
}
