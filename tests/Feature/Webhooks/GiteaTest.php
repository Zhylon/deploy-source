<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class GiteaTest extends ProviderTestCase
{
    protected string $provider = 'gitea';

    protected string $header = 'Gitea';

    protected string $commit = 'bffeb74224043ba2feb48d137756c8a9331c449a';

    protected function headers(string $body, string $event = 'push', string $secret = 'secret'): array
    {
        return ["X-$this->header-Event" => $event, "X-$this->header-Signature" => hash_hmac('sha256', $body, $secret)];
    }

    public function test_a_push_is_accepted(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->headers($body))->assertStatus(202);

        $this->assertPushed($this->commit);
    }

    public function test_an_invalid_or_missing_signature_is_rejected(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->headers($body, 'push', 'wrong'))->assertForbidden();
        $this->deliver($body, ["X-$this->header-Event" => 'push'])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_other_events_are_ignored(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->headers($body, 'create'))->assertStatus(202)->assertJson(['message' => 'Ignored']);

        Queue::assertNothingPushed();
    }
}
