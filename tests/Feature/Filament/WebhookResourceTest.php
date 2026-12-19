<?php

namespace Tests\Feature\Filament;

use App\Enums\DeliveryStatus;
use App\Enums\Role;
use App\Filament\Resources\Webhooks\Pages\CreateWebhook;
use App\Filament\Resources\Webhooks\Pages\EditWebhook;
use App\Filament\Resources\Webhooks\Pages\ListWebhooks;
use App\Filament\Resources\Webhooks\Pages\ViewWebhook;
use App\Models\Webhook;
use Livewire\Livewire;
use Tests\TestCase;

class WebhookResourceTest extends TestCase
{
    private const array DATA = ['name' => 'GitHub main', 'provider' => 'github', 'action' => 'staging', 'repository' => 'zhylon/deploy-source', 'branch' => 'main'];

    public function test_only_admins_manage_webhooks(): void
    {
        $webhook = Webhook::factory()->create();
        $this->get('/admin/webhooks')->assertRedirect('/admin/login');

        foreach ([Role::Developer, Role::Reader] as $role) {
            $this->signIn(role: $role);
            Livewire::test(ListWebhooks::class)->assertForbidden();
            Livewire::test(CreateWebhook::class)->assertForbidden();
            Livewire::test(ViewWebhook::class, ['record' => $webhook->id])->assertForbidden();
            Livewire::test(EditWebhook::class, ['record' => $webhook->id])->assertForbidden();
        }
    }

    public function test_a_recent_login_is_required(): void
    {
        $this->signIn();
        $this->travel(16)->minutes();

        $this->get('/admin/webhooks')->assertRedirect('/admin/confirm-login')->assertSessionHas('url.intended', url('/admin/webhooks'));
    }

    public function test_a_webhook_can_be_created_and_shows_the_secret_once(): void
    {
        $this->signIn();
        $page = Livewire::test(CreateWebhook::class)->fillForm(self::DATA)->call('create')->assertHasNoFormErrors();
        $webhook = Webhook::sole();

        $page->assertRedirect("/admin/webhooks/$webhook->id");
        $this->assertSame(40, strlen($webhook->secret));
        $this->assertSame(self::DATA, $webhook->only(array_keys(self::DATA)));

        $this->withSession([ViewWebhook::SECRET => $webhook->secret])->get("/admin/webhooks/$webhook->id")->assertSee($webhook->secret)->assertSee($webhook->url());
        session()->forget(ViewWebhook::SECRET);
        $this->get("/admin/webhooks/$webhook->id")->assertDontSee($webhook->secret);
        $this->get("/admin/webhooks/$webhook->id/edit")->assertDontSee($webhook->secret);
        $this->get('/admin/webhooks')->assertSee('GitHub main')->assertDontSee($webhook->secret);
    }

    public function test_invalid_webhooks_are_rejected(): void
    {
        $this->signIn();
        Livewire::test(CreateWebhook::class)->fillForm(['provider' => 'unknown', 'action' => 'unknown'])->call('create')->assertHasFormErrors(['name', 'provider', 'action']);

        $this->assertDatabaseCount('webhooks', 0);
    }

    public function test_a_webhook_can_be_changed_but_not_its_provider(): void
    {
        $webhook = Webhook::factory()->create(self::DATA + ['secret' => 'secret']);
        $this->signIn();

        Livewire::test(EditWebhook::class, ['record' => $webhook->id])->fillForm(['branch' => 'release/*', 'provider' => 'gitlab'])->call('save')->assertHasNoFormErrors();

        $this->assertSame(['release/*', 'github', 'secret'], array_values($webhook->refresh()->only(['branch', 'provider', 'secret'])));
    }

    public function test_the_secret_can_be_regenerated(): void
    {
        $webhook = Webhook::factory()->create(['secret' => 'old']);
        $this->signIn();

        $page = Livewire::test(ViewWebhook::class, ['record' => $webhook->id])->callAction('regenerate');

        $this->assertNotSame('old', $webhook->refresh()->secret);
        $page->assertSee($webhook->secret);
    }

    public function test_the_signing_token_of_gitlab_can_be_entered(): void
    {
        $token = 'whsec_'.base64_encode(random_bytes(32));
        $gitlab = Webhook::factory()->create(['provider' => 'gitlab']);
        $github = Webhook::factory()->create(['provider' => 'github']);
        $this->signIn();

        Livewire::test(ViewWebhook::class, ['record' => $github->id])->assertActionHidden('signingToken');
        Livewire::test(ViewWebhook::class, ['record' => $gitlab->id])->callAction('signingToken', ['token' => 'secret'])->assertHasFormErrors(['token']);
        $this->assertSame('secret', $gitlab->refresh()->secret);

        Livewire::test(ViewWebhook::class, ['record' => $gitlab->id])->callAction('signingToken', ['token' => $token])->assertHasNoFormErrors()->assertDontSee($token);
        $this->assertSame($token, $gitlab->refresh()->secret);
    }

    public function test_a_webhook_can_be_disabled_and_deleted(): void
    {
        $webhook = Webhook::factory()->create();
        $webhook->recordDelivery(DeliveryStatus::Ping);
        $this->signIn();

        Livewire::test(ViewWebhook::class, ['record' => $webhook->id])->callAction('toggle')->assertSee('Enable');
        $this->assertFalse($webhook->refresh()->active);

        Livewire::test(ViewWebhook::class, ['record' => $webhook->id])->callAction('delete')->assertRedirect('/admin/webhooks');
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
        $this->signIn()->get("/admin/webhooks/$webhook->id")->assertSeeInOrder(['Accepted', 'Rejected', 'Ignored', 'Ping']);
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
