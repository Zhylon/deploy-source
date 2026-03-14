<?php

namespace Tests\Feature\Filament;

use App\Enums\ExecutionStatus;
use App\Filament\Resources\Executions\Pages\ListExecutions;
use App\Filament\Resources\Executions\Pages\ViewExecution;
use App\Jobs\ProcessWebhookPush;
use App\Models\Execution;
use App\Models\Script;
use App\Models\Webhook;
use App\Support\OutputRecorder;
use App\Support\ScriptRunner;
use App\Webhooks\PushData;
use Livewire\Livewire;
use Mockery\MockInterface;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ExecutionResourceTest extends TestCase
{
    public function test_guests_can_not_see_the_history(): void
    {
        $this->get('/admin/history')->assertRedirect('/admin/login');
    }

    public function test_executions_of_users_are_recorded(): void
    {
        $this->expectScript('deploy.sh staging');
        $this->signIn()->execute('staging');

        $execution = Execution::sole();
        $this->assertSame(['staging', ExecutionStatus::Succeeded, 'Jane Doe'], [$execution->action, $execution->status, $execution->user->name]);
        $this->assertNotNull($execution->finished_at);

        $this->get('/admin/history')->assertOk()->assertSeeInOrder(['Staging', 'Succeeded', 'Jane Doe']);
    }

    public function test_executions_of_webhooks_are_recorded(): void
    {
        $this->expectScript('deploy.sh staging', false);
        $webhook = Webhook::factory()->create(['name' => 'GitHub main', 'action' => 'staging']);

        ProcessWebhookPush::dispatch($webhook, new PushData('push', 'zhylon/deploy-source', 'main'));

        $this->signIn()->get('/admin/history')->assertSeeInOrder(['Staging', 'Failed', 'GitHub main']);
    }

    public function test_a_timeout_is_recorded_as_failure(): void
    {
        $exception = new ProcessTimedOutException(new Process(['deploy.sh']), ProcessTimedOutException::TYPE_GENERAL);
        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldReceive('run')->andThrow($exception));

        $this->signIn()->execute('staging');

        $this->assertSame(ExecutionStatus::Failed, Execution::sole()->status);
        $this->assertStringContainsString('exceeded the timeout', Execution::sole()->output);
    }

    public function test_the_history_is_paginated(): void
    {
        foreach (range(1, 30) as $number) {
            Execution::create(['action' => "action-$number", 'status' => ExecutionStatus::Succeeded, 'started_at' => now()->subHours(100 - $number)]);
        }

        $this->signIn();
        $executions = Execution::latest('id')->get();
        Livewire::test(ListExecutions::class)
            ->assertCanSeeTableRecords($executions->take(25), inOrder: true)
            ->assertCanNotSeeTableRecords($executions->skip(25))
            ->call('gotoPage', 2)
            ->assertCanSeeTableRecords($executions->skip(25));
    }

    public function test_the_complete_output_is_stored(): void
    {
        Script::firstWhere('name', 'staging')->update(['command' => 'sh tests/Fixtures/output.sh']);

        $this->signIn()->execute('staging');

        $execution = Execution::sole();
        $this->assertSame(3, $execution->exit_code);
        $this->assertStringContainsString("green\n<b>ü</b>\n", $execution->output);
        $this->assertStringContainsString('problem', $execution->output);
        $this->signIn()->get("/admin/history/$execution->id")->assertSee('Exit code')->assertDontSee('<b>ü</b>', false);
    }

    public function test_the_output_can_be_followed(): void
    {
        $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Running, 'started_at' => now(), 'output' => "Größe\n"]);

        $this->signIn();
        $page = Livewire::test(ViewExecution::class, ['record' => $execution->id])
            ->assertSee('Größe')
            ->call('outputSince', 0)->assertReturned(['output' => "Größe\n", 'offset' => 6, 'status' => 'running', 'finished' => false]);

        $execution->update(['output' => "Größe\nfertig"]);
        $execution->finish(true, 0);

        $page->call('outputSince', 6)->assertReturned(['output' => 'fertig', 'offset' => 12, 'status' => 'succeeded', 'finished' => true])
            ->call('$refresh')->assertSee('Succeeded');
    }

    public function test_the_history_can_be_filtered(): void
    {
        [$failed, $succeeded] = array_map(fn (string $action, ExecutionStatus $status) => Execution::create(['action' => $action, 'status' => $status, 'started_at' => now()]),
            ['staging', 'production'], [ExecutionStatus::Failed, ExecutionStatus::Succeeded]);
        $this->signIn();

        Livewire::test(ListExecutions::class)->filterTable('status', 'failed')->assertCanSeeTableRecords([$failed])->assertCanNotSeeTableRecords([$succeeded]);
        Livewire::test(ListExecutions::class)->filterTable('action', 'production')->assertCanSeeTableRecords([$succeeded])->assertCanNotSeeTableRecords([$failed]);
    }

    public function test_the_output_is_saved_while_the_script_is_running(): void
    {
        $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Running, 'started_at' => now()]);
        $recorder = new OutputRecorder($execution);

        $recorder->append("first line\nincompl\xC3");
        $this->assertSame('first line', $execution->refresh()->output);

        $recorder->append("\xA8te");
        $recorder->finish();
        $this->assertSame("first line\nincomplète", $execution->refresh()->output);
    }

    public function test_guests_can_not_see_the_output(): void
    {
        $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Succeeded, 'started_at' => now()]);

        $this->get("/admin/history/$execution->id")->assertRedirect('/admin/login');
        Livewire::test(ViewExecution::class, ['record' => $execution->id])->assertForbidden();
    }
}
