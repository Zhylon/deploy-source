<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Enums\Role;
use App\Filament\Widgets\ScriptStatus;
use App\Models\Execution;
use App\Models\Webhook;
use App\Support\TargetStatus;
use App\Webhooks\PushData;
use Livewire\Livewire;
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
        $this->signIn(role: Role::Reader);
        Livewire::test(ScriptStatus::class)
            ->assertSeeInOrder(['Deployed', 'Latest push', 'Staging', 'up to date', 'abc1234 Fix the header', 'John Doe', 'GitLab', 'abc1234', 'main'])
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
        $this->signIn();
        Livewire::test(ScriptStatus::class)->assertSeeInOrder(['outdated', 'abc1234', 'def5678']);
    }

    public function test_users_deploy_the_latest_push(): void
    {
        Webhook::factory()->create(['last_push' => (new PushData('push', 'repository', 'main', 'def5678'))->toCommit(), 'last_push_at' => now()]);
        Webhook::factory()->create(['last_push' => (new PushData('push', 'repository', 'main', 'abc1234'))->toCommit(), 'last_push_at' => now()->subDay()]);
        $this->expectScript('deploy.sh staging');

        $this->signIn()->execute('staging');

        $this->assertSame('def5678', Execution::sole()->commit['sha']);
        $this->assertTrue($this->staging()->isCurrent());
    }

    public function test_the_status_is_unknown_without_commits(): void
    {
        $this->assertNull($this->staging()->isCurrent());
        $this->signIn();
        Livewire::test(ScriptStatus::class)->assertSeeInOrder(['Staging', 'never', 'unknown']);

        Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);
        $this->assertNull($this->staging()->isCurrent());
        Livewire::test(ScriptStatus::class)->assertDontSee('up to date');
    }
}
