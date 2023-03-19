<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class GitLabTest extends ProviderTestCase
{
    protected string $provider = 'gitlab';

    public function test_a_push_is_accepted(): void
    {
        $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => 'Push Hook', 'X-Gitlab-Token' => 'secret'])->assertStatus(202);

        $this->assertPushed('da1560886d4f094c3e6c9ef40349f7d38b5d27d7');
    }

    public function test_an_invalid_or_missing_token_is_rejected(): void
    {
        $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => 'Push Hook', 'X-Gitlab-Token' => 'wrong'])->assertForbidden();
        $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => 'Push Hook'])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_other_events_are_ignored(): void
    {
        foreach (['Tag Push Hook', 'Issue Hook'] as $event) {
            $this->deliver($this->fixture('push'), ['X-Gitlab-Event' => $event, 'X-Gitlab-Token' => 'secret'])->assertJson(['message' => 'Ignored']);
        }

        Queue::assertNothingPushed();
    }
}
