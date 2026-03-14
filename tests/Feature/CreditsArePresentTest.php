<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Webhook;
use Exception;
use Tests\TestCase;

class CreditsArePresentTest extends TestCase
{
    private function assertCredits(string $html): void
    {
        $this->assertStringContainsString('href="https://zhylon-systems.de"', $html);
        $this->assertStringContainsString('href="https://github.com/sponsors/TobyMaxham"', $html);
        $this->assertStringContainsString('href="https://buymeacoffee.com/tobymaxham"', $html);
    }

    public function test_the_login_page_shows_the_credits(): void
    {
        $this->assertCredits($this->get('/admin/login')->assertOk()->getContent());
    }

    public function test_the_admin_panel_shows_the_credits(): void
    {
        $webhook = Webhook::factory()->create();
        $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
        $this->signIn();

        foreach (['', '/deploy', '/scripts', '/history', "/history/$execution->id", '/activity', '/webhooks', '/webhooks/create', "/webhooks/$webhook->id", "/webhooks/$webhook->id/edit", '/users'] as $page) {
            $this->assertCredits($this->get("/admin$page")->assertOk()->getContent());
        }
    }

    public function test_the_deploy_page_shows_the_credits(): void
    {
        $this->assertCredits($this->signIn()->get('/')->assertOk()->getContent());
    }

    public function test_the_confirmation_page_shows_the_credits(): void
    {
        $this->assertCredits($this->signIn()->get('/admin/confirm-login')->assertOk()->getContent());
    }

    public function test_the_error_pages_show_the_credits(): void
    {
        $this->assertCredits($this->get('/does-not-exist')->assertNotFound()->getContent());

        foreach ([403, 419, 500, 503] as $code) {
            $this->assertCredits(view("errors.$code", ['exception' => new Exception])->render());
        }
    }
}
