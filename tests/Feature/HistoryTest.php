<?php

namespace Tests\Feature;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Models\Webhook;
use App\Support\Deployer;
use App\Support\ScriptRunner;
use Mockery\MockInterface;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    public function test_guests_can_not_see_the_history(): void
    {
        $this->get('/history')->assertRedirect('/login');
    }

    public function test_executions_of_users_are_recorded(): void
    {
        $this->expectScript('deploy.sh staging');
        $this->signIn()->post('/', ['environment' => 'staging']);

        $execution = Execution::sole();
        $this->assertSame(['staging', ExecutionStatus::Succeeded, 'Jane Doe'], [$execution->action, $execution->status, $execution->user->name]);
        $this->assertNotNull($execution->finished_at);

        $this->get('/history')->assertOk()->assertSeeInOrder(['Staging', 'Jane Doe', 'Succeeded']);
    }

    public function test_executions_of_webhooks_are_recorded(): void
    {
        $this->expectScript('deploy.sh staging', false);
        $webhook = Webhook::factory()->create(['name' => 'GitHub main', 'action' => 'staging']);

        $this->assertFalse(Deployer::runAction('staging', $webhook));

        $this->signIn()->get('/history')->assertSeeInOrder(['Staging', 'GitHub main', 'Failed']);
    }

    public function test_a_timeout_is_recorded_as_failure(): void
    {
        $exception = new ProcessTimedOutException(new Process(['deploy.sh']), ProcessTimedOutException::TYPE_GENERAL);
        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldReceive('run')->andThrow($exception));

        $this->signIn()->post('/', ['environment' => 'staging'])->assertSessionHasErrors('deploy');

        $this->assertSame(ExecutionStatus::Failed, Execution::sole()->status);
    }

    public function test_the_history_is_paginated(): void
    {
        foreach (range(1, 30) as $number) {
            Execution::create(['action' => "action-$number", 'status' => ExecutionStatus::Succeeded, 'started_at' => now()->subHours(100 - $number)]);
        }

        $this->signIn()->get('/history')->assertSee('action-30')->assertSee('action-6')->assertDontSee('action-5<', false);
        $this->get('/history?page=2')->assertSee('action-5')->assertDontSee('action-30');
    }
}
