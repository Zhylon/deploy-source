<?php

namespace Tests\Feature;

use App\Enums\ActivityType;
use App\Events\LoginRejected;
use App\Events\LoginSucceeded;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    /**
     * @param  array<int, array{ActivityType, string}>  $expected
     */
    private function assertLogged(array $expected): void
    {
        $this->assertSame($expected, ActivityLog::orderBy('id')->get()->map(fn (ActivityLog $log) => [$log->type, $log->message])->all());
    }

    public function test_successful_actions_are_logged(): void
    {
        $this->expectScript('deploy.sh staging');
        $this->signIn()->post('/', ['environment' => 'staging']);

        $this->assertLogged([
            [ActivityType::ActionStarted, 'Action "staging" started'],
            [ActivityType::ActionFinished, 'Action "staging" finished'],
        ]);
        $this->assertSame('Jane Doe', ActivityLog::first()->user->name);
    }

    public function test_failed_actions_are_logged(): void
    {
        $this->expectScript('deploy.sh staging', false);
        $this->signIn()->post('/', ['environment' => 'staging']);

        $this->assertLogged([
            [ActivityType::ActionStarted, 'Action "staging" started'],
            [ActivityType::ActionFailed, 'Action "staging" failed'],
        ]);
    }

    public function test_webhooks_are_logged(): void
    {
        $this->expectScript('deploy.sh staging');
        $webhook = Webhook::factory()->create(['name' => 'Main', 'provider' => 'gitlab', 'action' => 'staging', 'secret' => 'secret', 'repository' => null, 'branch' => null]);
        $body = (string) file_get_contents(base_path('tests/Fixtures/Webhooks/gitlab/push.json'));

        foreach (['wrong', 'secret'] as $token) {
            $this->call('POST', $webhook->url(), server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_GITLAB_EVENT' => 'Push Hook', 'HTTP_X_GITLAB_TOKEN' => $token], content: $body);
        }

        $this->assertLogged([
            [ActivityType::WebhookRejected, 'Webhook "Main" rejected an invalid request'],
            [ActivityType::WebhookReceived, 'Webhook "Main" received a push to main'],
            [ActivityType::ActionStarted, 'Action "staging" started'],
            [ActivityType::ActionFinished, 'Action "staging" finished'],
        ]);
        $this->assertSame($webhook->id, ActivityLog::latest('id')->first()->context['webhook_id']);
    }

    public function test_logins_are_logged(): void
    {
        LoginSucceeded::dispatch(User::factory()->create(['name' => 'Jane Doe']), 'github', '127.0.0.1');
        LoginRejected::dispatch('github', 'john@example.com', '127.0.0.1');

        $this->assertLogged([
            [ActivityType::Login, 'Jane Doe signed in'],
            [ActivityType::LoginRejected, 'Login of john@example.com was rejected'],
        ]);
        $this->assertSame(['provider' => 'github', 'ip' => '127.0.0.1'], ActivityLog::first()->context);
    }

    public function test_every_event_has_exactly_one_listener(): void
    {
        foreach ([LoginSucceeded::class, LoginRejected::class] as $event) {
            $this->assertCount(1, Event::getListeners($event));
        }
    }

    public function test_the_endpoint_returns_the_latest_entries(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        foreach (range(1, 25) as $number) {
            ActivityLog::create(['type' => ActivityType::Login, 'message' => "Entry $number", 'user_id' => $user->id, 'context' => ['ip' => '127.0.0.1']]);
        }

        $response = $this->signIn()->getJson('/activity')->assertOk()->assertJsonCount(20, 'data');

        $this->assertSame(['Entry 25', 'Entry 6'], [$response->json('data.0.message'), $response->json('data.19.message')]);
        $this->assertSame(['id', 'message', 'user', 'url', 'color', 'date'], array_keys($response->json('data.0')));
        $this->get('/')->assertSee('data-vue="ActivityLog"', false)->assertSee('Entry 25')->assertDontSee('Entry 5&quot;', false);
    }

    public function test_guests_can_not_read_the_activity_log(): void
    {
        $this->getJson('/activity')->assertUnauthorized();
    }
}
