<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_guests_see_the_landing_page_without_any_data(): void
    {
        User::factory()->create(['name' => 'Jane Doe']);
        Webhook::factory()->create(['name' => 'GitHub main', 'repository' => 'zhylon/deploy-source']);
        Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now(), 'commit' => ['sha' => 'abc1234def', 'message' => 'Fix it']]);
        config(['deployment.repository.username' => 'zhylon', 'deployment.repository.reponame' => 'deploy-source']);

        $response = $this->get('/')->assertOk()->assertSee('Sign in')->assertSee('href="'.url('/admin/login').'"', false);

        foreach (['staging', 'production', 'Jane', 'GitHub main', 'zhylon/deploy-source', 'abc1234', 'Fix it'] as $secret) {
            $response->assertDontSee($secret);
        }
        Http::assertNothingSent();
    }

    public function test_the_landing_page_can_be_disabled(): void
    {
        config(['deployment.landing_page' => false]);

        $this->get('/')->assertRedirect('/admin/login');
        $this->signIn()->get('/')->assertRedirect('/admin');
    }

    public function test_signed_in_users_are_redirected_to_the_panel(): void
    {
        $this->signIn()->get('/')->assertRedirect('/admin');
    }

    public function test_the_previous_pages_are_gone(): void
    {
        foreach (['/commits', '/activity', '/history', '/settings/webhooks', '/settings/users'] as $url) {
            $this->signIn()->get($url)->assertNotFound();
        }
    }
}
