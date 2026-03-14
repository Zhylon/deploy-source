<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Webhook;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    private function assertPolicy(TestResponse $response): void
    {
        $policy = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $policy);
        $this->assertStringNotContainsString('http', $policy);
        $this->assertStringNotContainsString('unsafe', $policy);
        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-(\w+)'/", $policy, $matches));

        // Every inline script and style must have the nonce, style attributes are always blocked.
        preg_match_all('/<(?:script|style)\b[^>]*>/', $response->getContent(), $tags);
        foreach ($tags[0] as $tag) {
            $this->assertStringContainsString("nonce=\"$matches[1]\"", $tag);
        }
        $this->assertDoesNotMatchRegularExpression('/<[^>]+\s(style|on\w+)=/', $response->getContent());
    }

    public function test_the_pages_comply_with_the_policy(): void
    {
        $this->assertPolicy($this->get('/does-not-exist')->assertNotFound());

        $this->assertPolicy($this->signIn()->get('/')->assertOk());
    }

    public function test_the_admin_panel_only_has_the_documented_exceptions(): void
    {
        $this->assertPanelPolicy($this->get('/admin/login')->assertOk());

        Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
        Webhook::factory()->create();
        $this->signIn();
        foreach (['/admin', '/admin/deploy', '/admin/scripts', '/admin/scripts/create', '/admin/history', '/admin/history/1', '/admin/activity', '/admin/webhooks', '/admin/webhooks/create', '/admin/webhooks/1', '/admin/users', '/admin/confirm-login'] as $url) {
            $this->assertPanelPolicy($this->get($url)->assertOk());
        }
    }

    private function assertPanelPolicy(TestResponse $response): void
    {
        $policy = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('http', $policy);
        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-(\w+)' 'unsafe-eval';/", $policy, $matches));
        $this->assertStringContainsString("style-src 'self' 'nonce-$matches[1]'; style-src-attr 'unsafe-inline';", $policy);

        preg_match_all('/<(?:script(?![^>]*\ssrc=)|style)\b[^>]*>/', $response->getContent(), $tags);
        $this->assertNotEmpty($tags[0]);
        foreach ($tags[0] as $tag) {
            $this->assertStringContainsString("nonce=\"$matches[1]\"", $tag);
        }
    }

    public function test_the_nonce_changes_with_every_request(): void
    {
        $this->assertNotSame(
            $this->get('/admin/login')->headers->get('Content-Security-Policy'),
            $this->get('/admin/login')->headers->get('Content-Security-Policy')
        );
    }
}
