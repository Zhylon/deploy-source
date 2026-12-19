<?php

namespace Tests\Feature\Webhooks;

use App\Jobs\ProcessWebhookPush;
use Illuminate\Support\Facades\Queue;

class GitHubTest extends ProviderTestCase
{
    protected string $provider = 'github';

    private function headers(string $body, string $event = 'push', string $secret = 'secret'): array
    {
        return [
            'X-GitHub-Event' => $event,
            'X-GitHub-Delivery' => '72d3162e-cc78-11e3-81ab-4c9367dc0958',
            'X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $body, $secret),
        ];
    }

    public function test_a_push_is_accepted(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->headers($body))->assertStatus(202)->assertJson(['message' => 'Accepted']);

        Queue::assertPushed(fn (ProcessWebhookPush $job): bool => $job->push->repository === 'Zhylon/deploy-source'
            && $job->push->branch === 'main'
            && $job->push->commit === '0d1a26e67d8f5eaf1f6ba5c57fc3c7d91ac0fd1c'
            && $job->push->message === 'Fix the build'
            && $job->push->author === 'Jane Doe <jane@example.com>');
    }

    public function test_an_invalid_or_missing_signature_is_rejected(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, $this->headers($body, 'push', 'wrong'))->assertForbidden();
        $this->deliver($body.' ', $this->headers($body))->assertForbidden();
        $this->deliver($body, ['X-GitHub-Event' => 'push'])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_sha1_signatures_are_only_accepted_if_enabled(): void
    {
        $body = $this->fixture('push');
        $headers = ['X-GitHub-Event' => 'push', 'X-Hub-Signature' => 'sha1='.hash_hmac('sha1', $body, 'secret')];

        $this->deliver($body, $headers)->assertForbidden();

        config(['webhooks.github.allow_sha1' => true]);
        $this->deliver($body, $headers)->assertStatus(202);
        $this->deliver($body, $headers + ['X-Hub-Signature-256' => 'sha256=wrong'])->assertForbidden();
    }

    public function test_a_ping_is_answered(): void
    {
        $body = $this->fixture('ping');

        $this->deliver($body, $this->headers($body, 'ping'))->assertOk()->assertJson(['message' => 'pong']);
    }

    public function test_other_events_tags_and_deleted_branches_are_ignored(): void
    {
        $body = $this->fixture('push');
        $this->deliver($body, $this->headers($body, 'issues'))->assertStatus(202)->assertJson(['message' => 'Ignored']);

        $tag = str_replace('refs/heads/main', 'refs/tags/main', $body);
        $this->deliver($tag, $this->headers($tag))->assertJson(['message' => 'Ignored']);

        $deleted = str_replace('0d1a26e67d8f5eaf1f6ba5c57fc3c7d91ac0fd1c', str_repeat('0', 40), $body);
        $this->deliver($deleted, $this->headers($deleted))->assertJson(['message' => 'Ignored']);

        Queue::assertNothingPushed();
    }
}
