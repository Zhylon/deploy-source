<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class BitbucketTest extends ProviderTestCase
{
    protected string $provider = 'bitbucket';

    private function sign(string $body, string $secret = 'secret'): array
    {
        return ['X-Event-Key' => 'repo:push', 'X-Hub-Signature' => 'sha256='.hash_hmac('sha256', $body, $secret)];
    }

    public function test_a_signed_push_is_accepted(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->sign($body))->assertStatus(202);

        $this->assertPushed('709d658dc5b6d6afcd46049c2f332ee3f515a67d');
    }

    public function test_an_invalid_signature_is_rejected(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->sign($body, 'wrong'))->assertForbidden();
        $this->deliver($body, $this->sign($body, 'wrong'), '?secret=secret')->assertForbidden();
        $this->deliver($body, ['X-Hub-Signature' => ''] + $this->sign($body))->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_a_push_with_the_secret_in_the_url_is_accepted(): void
    {
        $this->deliver($this->fixture('push'), ['X-Event-Key' => 'repo:push'], '?secret=secret')->assertStatus(202);

        $this->assertPushed('709d658dc5b6d6afcd46049c2f332ee3f515a67d');
    }

    public function test_a_wrong_or_missing_secret_is_rejected(): void
    {
        foreach (['?secret=wrong', '?secret=', '?secret[]=secret', ''] as $query) {
            $this->deliver($this->fixture('push'), ['X-Event-Key' => 'repo:push'], $query)->assertForbidden();
        }

        Queue::assertNothingPushed();
    }

    public function test_unknown_events_are_ignored(): void
    {
        $this->deliver($this->fixture('push'), ['X-Event-Key' => 'repo:fork'], '?secret=secret')->assertStatus(202)->assertJson(['message' => 'Ignored']);

        Queue::assertNothingPushed();
    }

    public function test_a_ping_is_answered(): void
    {
        $this->deliver('{}', ['X-Event-Key' => 'diagnostics:ping'], '?secret=secret')->assertOk()->assertJson(['message' => 'pong']);
    }
}
