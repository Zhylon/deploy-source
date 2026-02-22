<?php

namespace Tests\Feature;

use App\Enums\DeliveryStatus;
use App\Models\Webhook;
use Tests\TestCase;

class WebhookSettingsTest extends TestCase
{
    private const DATA = ['name' => 'GitHub main', 'provider' => 'github', 'action' => 'staging', 'repository' => 'zhylon/deploy-source', 'branch' => 'main'];

    public function test_guests_are_redirected_to_the_login(): void
    {
        $this->get('/settings/webhooks')->assertRedirect('/login');
        $this->post('/settings/webhooks', self::DATA)->assertRedirect('/login');
        $this->assertDatabaseCount('webhooks', 0);
    }

    public function test_a_recent_login_is_required(): void
    {
        $this->signIn();
        $this->travel(16)->minutes();

        $this->get('/settings/webhooks')->assertRedirect('/admin/confirm-login')->assertSessionHas('url.intended', url('/settings/webhooks'));
        $this->post('/settings/webhooks', self::DATA)->assertRedirect('/admin/confirm-login');
        $this->assertDatabaseCount('webhooks', 0);
    }

    public function test_a_webhook_can_be_created_and_shows_the_secret_once(): void
    {
        $response = $this->signIn()->post('/settings/webhooks', self::DATA);
        $webhook = Webhook::sole();

        $response->assertRedirect("/settings/webhooks/$webhook->id");
        $this->assertSame(40, strlen($webhook->secret));
        $this->assertSame(self::DATA, $webhook->only(array_keys(self::DATA)));

        $this->get("/settings/webhooks/$webhook->id")->assertSee($webhook->secret)->assertSee($webhook->url());
        $this->get("/settings/webhooks/$webhook->id")->assertDontSee($webhook->secret);
        $this->get('/settings/webhooks')->assertSee('GitHub main')->assertDontSee($webhook->secret);
    }

    public function test_invalid_webhooks_are_rejected(): void
    {
        $this->signIn()->post('/settings/webhooks', ['provider' => 'unknown', 'action' => 'unknown'])->assertSessionHasErrors(['name', 'provider', 'action']);

        $this->assertDatabaseCount('webhooks', 0);
    }

    public function test_the_secret_can_be_regenerated(): void
    {
        $webhook = Webhook::factory()->create(['secret' => 'old']);

        $this->signIn()->post("/settings/webhooks/$webhook->id/secret")->assertSessionHas('secret', $webhook->refresh()->secret);

        $this->assertNotSame('old', $webhook->secret);
    }

    public function test_a_webhook_can_be_disabled_and_deleted(): void
    {
        $webhook = Webhook::factory()->create();
        $webhook->recordDelivery(DeliveryStatus::Ping);

        $this->signIn()->post("/settings/webhooks/$webhook->id/toggle");
        $this->assertFalse($webhook->refresh()->active);
        $this->get('/settings/webhooks')->assertSee('disabled');

        $this->delete("/settings/webhooks/$webhook->id")->assertRedirect('/settings/webhooks');
        $this->assertModelMissing($webhook);
        $this->assertDatabaseCount('webhook_deliveries', 0);
    }

    public function test_deliveries_are_recorded(): void
    {
        $webhook = Webhook::factory()->create(self::DATA + ['secret' => 'secret']);
        $body = (string) file_get_contents(base_path('tests/Fixtures/Webhooks/github/push.json'));
        $send = fn (string $body, string $event, string $secret = 'secret') => $this->call('POST', $webhook->url(), server: [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_GITHUB_EVENT' => $event, 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret),
        ], content: $body);
        $this->expectScript('deploy.sh staging');

        $send($body, 'ping');
        $send($body, 'issues');
        $send($body, 'push', 'wrong');
        $send($body, 'push');

        $this->assertSame(['ping', 'ignored', 'rejected', 'accepted'], $webhook->deliveries->pluck('status.value')->all());
        $this->assertSame([null, 'main'], [$webhook->deliveries[2]->event ?: null, $webhook->deliveries[3]->branch]);
        $this->signIn()->get("/settings/webhooks/$webhook->id")->assertSeeInOrder(['Accepted', 'Rejected', 'Ignored', 'Ping']);
    }

    public function test_only_the_latest_deliveries_are_kept(): void
    {
        [$webhook, $other] = Webhook::factory()->count(2)->create();
        $other->recordDelivery(DeliveryStatus::Ping);

        foreach (range(1, 53) as $number) {
            $webhook->recordDelivery(DeliveryStatus::Ignored, "event-$number");
        }

        $this->assertSame(50, $webhook->deliveries()->count());
        $this->assertSame('event-4', $webhook->deliveries()->oldest('id')->value('event'));
        $this->assertSame(1, $other->deliveries()->count());
    }
}
