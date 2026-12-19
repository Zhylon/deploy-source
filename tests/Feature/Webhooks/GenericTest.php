<?php

namespace Tests\Feature\Webhooks;

use Illuminate\Support\Facades\Queue;

class GenericTest extends ProviderTestCase
{
    protected string $provider = 'generic';

    private const string COMMIT = '5f3a2c1d9b8e7f6a5b4c3d2e1f0a9b8c7d6e5f4a';

    public function test_a_push_is_accepted(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, ['X-Signature' => hash_hmac('sha256', $body, 'secret')])->assertStatus(202);

        $this->assertPushed(self::COMMIT, '', '');
    }

    public function test_the_signature_and_the_paths_are_configurable(): void
    {
        config(['webhooks.generic' => [
            'header' => 'X-Custom', 'algorithm' => 'sha512', 'prefix' => 'sha512=',
            'repository' => 'repo', 'branch' => 'build.branch', 'commit' => 'build.commit',
        ]]);
        $body = json_encode(['repo' => 'zhylon/deploy-source', 'build' => ['branch' => 'main', 'commit' => self::COMMIT]]);

        $this->deliver($body, ['X-Custom' => 'sha512='.hash_hmac('sha512', $body, 'secret')])->assertStatus(202);

        $this->assertPushed(self::COMMIT, '', '');
    }

    public function test_an_invalid_or_missing_signature_is_rejected(): void
    {
        $body = $this->fixture('push');

        $this->deliver($body, ['X-Signature' => hash_hmac('sha256', $body, 'wrong')])->assertForbidden();
        $this->deliver($body, [])->assertForbidden();

        config(['webhooks.generic.algorithm' => 'crc32b']);
        $this->deliver($body, ['X-Signature' => hash_hmac('sha256', $body, 'secret')])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_requests_without_a_branch_are_ignored(): void
    {
        foreach (['{}', '{"ref": "refs/tags/v1.0.0"}', '{"ref": {"name": "main"}}'] as $body) {
            $this->deliver($body, ['X-Signature' => hash_hmac('sha256', $body, 'secret')])->assertStatus(202)->assertJson(['message' => 'Ignored']);
        }

        Queue::assertNothingPushed();
    }
}
