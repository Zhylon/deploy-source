<?php

namespace Tests\Feature\Webhooks;

use App\Jobs\ProcessWebhookPush;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;

class SourceHutTest extends ProviderTestCase
{
    protected string $provider = 'sourcehut';

    private string $privateKey;

    protected function setUp(): void
    {
        parent::setUp();

        $keys = sodium_crypto_sign_keypair();
        $this->privateKey = sodium_crypto_sign_secretkey($keys);
        config(['webhooks.sourcehut.public_key' => base64_encode(sodium_crypto_sign_publickey($keys))]);
        $this->webhook->update(['repository' => '~zhylon/deploy-source']);
    }

    private function send(string $body, string $query = '?secret=secret', ?string $signed = null): TestResponse
    {
        return $this->deliver($body, [
            'X-Payload-Nonce' => 'nonce',
            'X-Payload-Signature' => base64_encode(sodium_crypto_sign_detached(($signed ?? $body).'nonce', $this->privateKey)),
        ], $query);
    }

    public function test_a_push_is_accepted(): void
    {
        $this->send($this->fixture('push'))->assertStatus(202);

        Queue::assertPushed(ProcessWebhookPush::class, 1);
        Queue::assertPushed(fn (ProcessWebhookPush $job): bool => $job->push->toCommit() === [
            'sha' => 'da1560886d4f094c3e6c9ef40349f7d38b5d27d7', 'message' => 'Fix the build', 'author' => 'Jane Doe <jane@example.com>', 'branch' => 'main',
        ] && $job->push->repository === '~zhylon/deploy-source');
    }

    public function test_the_secret_is_required(): void
    {
        foreach (['', '?secret=wrong', '?secret[]=secret'] as $query) {
            $this->send($this->fixture('push'), $query)->assertForbidden();
        }

        Queue::assertNothingPushed();
    }

    public function test_an_invalid_signature_is_rejected(): void
    {
        $this->send($this->fixture('push'), signed: 'other')->assertForbidden();
        $this->deliver($this->fixture('push'), ['X-Payload-Nonce' => 'nonce'], '?secret=secret')->assertForbidden();
        $this->deliver($this->fixture('push'), ['X-Payload-Nonce' => 'nonce', 'X-Payload-Signature' => 'invalid'], '?secret=secret')->assertForbidden();

        config(['webhooks.sourcehut.public_key' => '']);
        $this->send($this->fixture('push'))->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_other_events_are_ignored(): void
    {
        $this->send(str_replace('GIT_POST_RECEIVE', 'REPO_UPDATE', $this->fixture('push')))->assertJson(['message' => 'Ignored']);

        Queue::assertNothingPushed();
    }

    public function test_the_default_key_is_valid(): void
    {
        $config = require config_path('webhooks.php');

        $this->assertSame(SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES, strlen((string) base64_decode($config['sourcehut']['public_key'], true)));
    }
}
