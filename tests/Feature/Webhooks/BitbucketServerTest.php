<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class BitbucketServerTest extends ProviderTestCase
{
    protected string $provider = 'bitbucket-server';

    private function headers(string $body, string $event = 'repo:refs_changed', string $secret = 'secret'): array
    {
        return ['X-Event-Key' => $event, 'X-Request-Id' => '1', 'X-Hub-Signature' => 'sha256='.hash_hmac('sha256', $body, $secret)];
    }

    public function test_a_push_is_accepted(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->headers($body))->assertStatus(202);

        $this->assertPushed('178864a7d521b6f5e720b386b2c2b0ef8563e0dc');
    }

    public function test_an_invalid_or_missing_signature_is_rejected(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->headers($body, secret: 'wrong'))->assertForbidden();
        $this->deliver($body, ['X-Event-Key' => 'repo:refs_changed'])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_a_ping_is_answered_and_other_events_are_ignored(): void
    {
        $this->deliver('{"test":true}', $this->headers('{"test":true}', 'diagnostics:ping'))->assertOk()->assertJson(['message' => 'pong']);

        $body = $this->fixture('push');
        $this->deliver($body, $this->headers($body, 'repo:modified'))->assertJson(['message' => 'Ignored']);

        Queue::assertNothingPushed();
    }
}
