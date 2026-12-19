<?php

namespace Tests\Feature\Webhooks;

use App\Jobs\ProcessWebhookPush;
use App\Models\Webhook;
use App\Webhooks\Contracts\WebhookProvider;
use App\Webhooks\PushData;
use App\Webhooks\WebhookManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['webhooks.providers' => ['fake' => 'Fake']]);

        $this->app->make(WebhookManager::class)->extend('fake', fn (): WebhookProvider => new class implements WebhookProvider
        {
            public function verify(Request $request, Webhook $webhook): bool
            {
                return $request->input('secret') === $webhook->secret;
            }

            public function event(Request $request): string
            {
                return $request->input('event', 'push');
            }

            public function isPing(Request $request): bool
            {
                return $this->event($request) === 'ping';
            }

            public function toPushes(Request $request): array
            {
                return array_map(fn ($branch): PushData => new PushData('push', 'Zhylon/deploy-source', $branch), $request->input('branches', []));
            }
        });
    }

    public function test_a_matching_push_executes_the_action_once(): void
    {
        $webhook = Webhook::factory()->create(['provider' => 'fake', 'branch' => 'release/*']);
        $this->expectScript('deploy.sh staging');

        $this->postJson($webhook->url(), ['secret' => 'secret', 'branches' => ['main', 'release/1', 'release/2']])->assertStatus(202);
    }

    public function test_the_push_is_processed_by_the_queue(): void
    {
        Queue::fake();
        $webhook = Webhook::factory()->create(['provider' => 'fake']);

        $this->postJson($webhook->url(), ['secret' => 'secret', 'branches' => ['main']])->assertStatus(202);

        Queue::assertPushed(ProcessWebhookPush::class, fn ($job): bool => $job->webhook->is($webhook) && $job->push->branch === 'main');
    }

    public function test_other_branches_and_repositories_are_ignored(): void
    {
        $this->expectNoScript();
        $payload = ['secret' => 'secret', 'branches' => ['main']];

        $this->postJson(Webhook::factory()->create(['provider' => 'fake', 'branch' => 'develop'])->url(), $payload)->assertStatus(202);
        $this->postJson(Webhook::factory()->create(['provider' => 'fake', 'repository' => 'other/*'])->url(), $payload)->assertStatus(202);
    }

    public function test_pings_are_answered(): void
    {
        $this->expectNoScript();

        $this->postJson(Webhook::factory()->create(['provider' => 'fake'])->url(), ['secret' => 'secret', 'event' => 'ping'])
            ->assertOk()->assertJson(['message' => 'pong']);
    }

    public function test_invalid_requests_are_rejected(): void
    {
        $this->expectNoScript();
        $payload = ['secret' => 'secret', 'branches' => ['main']];
        $webhook = Webhook::factory()->create(['provider' => 'fake']);

        $this->postJson($webhook->url(), ['branches' => ['main']])->assertForbidden();
        $this->postJson("/webhooks/unknown/$webhook->id", $payload)->assertNotFound();
        $this->postJson('/webhooks/fake/999', $payload)->assertNotFound();

        $webhook->update(['active' => false]);
        $this->postJson($webhook->url(), $payload)->assertNotFound();
    }

    public function test_webhooks_are_created_with_an_encrypted_secret(): void
    {
        $this->artisan('webhook:create', ['provider' => 'fake', 'action' => 'staging', '--secret' => 'top-secret'])
            ->expectsOutputToContain('/webhooks/fake/')->assertSuccessful();

        $this->assertSame('top-secret', Webhook::first()->secret);
        $this->assertNotSame('top-secret', DB::table('webhooks')->value('secret'));

        $this->artisan('webhook:create', ['provider' => 'nope', 'action' => 'staging'])->assertFailed();
        $this->artisan('webhook:create', ['provider' => 'fake', 'action' => 'nope'])->assertFailed();
    }
}
