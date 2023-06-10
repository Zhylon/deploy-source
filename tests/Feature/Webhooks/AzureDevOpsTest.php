<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class AzureDevOpsTest extends ProviderTestCase
{
    protected string $provider = 'azure-devops';

    public function test_a_push_is_accepted_with_basic_authentication(): void
    {
        $this->deliver($this->fixture('push'), ['Authorization' => 'Basic '.base64_encode('deploy:secret')])->assertStatus(202);

        $this->assertPushed('33b55f7cb7e7e245323987634f960cf4a6e6bc74');
    }

    public function test_a_push_is_accepted_with_the_custom_header(): void
    {
        $this->deliver($this->fixture('push'), ['X-Webhook-Secret' => 'secret'])->assertStatus(202)->assertJson(['message' => 'Accepted']);
    }

    public function test_invalid_or_missing_credentials_are_rejected(): void
    {
        $this->deliver($this->fixture('push'), ['Authorization' => 'Basic '.base64_encode('deploy:wrong')])->assertForbidden();
        $this->deliver($this->fixture('push'), ['X-Webhook-Secret' => 'wrong'])->assertForbidden();
        $this->deliver($this->fixture('push'), [])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_other_events_are_ignored(): void
    {
        $this->deliver('{"eventType": "build.complete"}', ['X-Webhook-Secret' => 'secret'])->assertJson(['message' => 'Ignored']);

        Queue::assertNothingPushed();
    }
}
