<?php

namespace Tests\Feature\Webhooks;

use App\Jobs\ProcessWebhookPush;
use App\Models\Webhook;
use App\Webhooks\PushData;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Sends the raw fixtures of a provider to the webhook endpoint.
 */
abstract class ProviderTestCase extends TestCase
{
    protected string $provider;

    protected Webhook $webhook;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->webhook = Webhook::factory()->create(['provider' => $this->provider]);
    }

    protected function fixture(string $name): string
    {
        return file_get_contents(base_path("tests/Fixtures/Webhooks/$this->provider/$name.json"));
    }

    /**
     * @param  array<string, string>  $headers
     */
    protected function deliver(string $body, array $headers, string $query = ''): TestResponse
    {
        $server = $this->transformHeadersToServerVars($headers + ['Content-Type' => 'application/json', 'Accept' => 'application/json']);

        if (preg_match('/^Basic (.+)$/', $headers['Authorization'] ?? '', $matches)) {
            [$server['PHP_AUTH_USER'], $server['PHP_AUTH_PW']] = explode(':', base64_decode($matches[1]), 2);
        }

        return $this->call('POST', $this->webhook->url().$query, [], [], [], $server, $body);
    }

    protected function assertPushed(string $commit, string $message = 'Fix the build', string $author = 'Jane Doe <jane@example.com>'): void
    {
        Queue::assertPushed(ProcessWebhookPush::class, 1);
        Queue::assertPushed(function (ProcessWebhookPush $job) use ($commit, $message, $author): true {
            $this->assertInstanceOf(PushData::class, $job->push);
            $this->assertSame(['zhylon/deploy-source', 'main', $commit, $message, $author], [
                $job->push->repository, $job->push->branch, $job->push->commit, $job->push->message, $job->push->author,
            ]);

            return true;
        });
    }
}
