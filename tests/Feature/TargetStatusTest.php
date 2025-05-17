<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Enums\Role;
use App\Models\Execution;
use App\Models\Webhook;
use App\Support\TargetStatus;
use App\Webhooks\PushData;
use Tests\TestCase;

class TargetStatusTest extends TestCase
{
    /**
     * Sends a push as GitLab does.
     */
    private function push(Webhook $webhook, string $commit): void
    {
        $this->postJson($webhook->url(), [
            'object_kind' => 'push', 'ref' => 'refs/heads/main', 'checkout_sha' => $commit, 'after' => $commit,
            'project' => ['path_with_namespace' => 'zhylon/deploy-source'],
            'commits' => [['id' => $commit, 'message' => "Fix the header\n\nDetails", 'author' => ['name' => 'John Doe']]],
        ], ['X-Gitlab-Event' => 'Push Hook', 'X-Gitlab-Token' => 'secret'])->assertSuccessful();
    }

    private function staging(): TargetStatus
    {
        return TargetStatus::all()->firstWhere('label', 'Staging');
    }

    public function test_a_successful_webhook_deployment_is_up_to_date(): void
    {
        $this->expectScript('deploy.sh staging');
        $this->push(Webhook::factory()->create(['provider' => 'gitlab', 'name' => 'GitLab']), 'abc1234def');

        $this->assertTrue($this->staging()->isCurrent());
        $this->signIn(role: Role::Reader)->get('/')
            ->assertSeeInOrder(['Staging', 'up to date', 'Deployed', 'abc1234', 'Fix the header', 'John Doe', 'GitLab', 'Latest push', 'abc1234'])
            ->assertDontSee('Details');
    }

    public function test_a_failed_deployment_is_outdated(): void
    {
        $webhook = Webhook::factory()->create(['provider' => 'gitlab']);
        $this->expectScript('deploy.sh staging');
        $this->push($webhook, 'abc1234def');
        $this->expectScript('deploy.sh staging', false);
        $this->push($webhook, 'def5678abc');

        $this->assertFalse($this->staging()->isCurrent());
        $this->signIn()->get('/')->assertSeeInOrder(['outdated', 'Deployed', 'abc1234', 'Latest push', 'def5678']);
    }

    public function test_users_deploy_the_latest_push(): void
    {
        Webhook::factory()->create(['last_push' => (new PushData('push', 'repository', 'main', 'def5678'))->toCommit(), 'last_push_at' => now()]);
        Webhook::factory()->create(['last_push' => (new PushData('push', 'repository', 'main', 'abc1234'))->toCommit(), 'last_push_at' => now()->subDay()]);
        $this->expectScript('deploy.sh staging');

        $this->signIn()->post('/', ['environment' => 'staging']);

        $this->assertSame('def5678', Execution::sole()->commit['sha']);
        $this->assertTrue($this->staging()->isCurrent());
    }

    public function test_the_status_is_unknown_without_commits(): void
    {
        $this->assertNull($this->staging()->isCurrent());
        $this->signIn()->get('/')->assertSeeInOrder(['Deployed', 'never', 'Latest push', 'unknown']);

        Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
        $this->assertNull($this->staging()->isCurrent());
        $this->get('/')->assertOk();
    }
}
