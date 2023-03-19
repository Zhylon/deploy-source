<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class BitbucketTest extends ProviderTestCase
{
    protected string $provider = 'bitbucket';

    public function test_a_push_is_accepted(): void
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
