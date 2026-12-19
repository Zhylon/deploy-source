<?php

namespace Tests\Feature\Filament;

use App\Enums\ExecutionStatus;
use App\Enums\Role;
use App\Filament\Pages\Deploy;
use App\Jobs\ExecuteScript;
use App\Models\Execution;
use App\Models\Script;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class DeployPageTest extends TestCase
{
    public function test_guests_are_redirected_to_the_login(): void
    {
        $this->get('/admin/deploy')->assertRedirect('/admin/login');
    }

    public function test_the_page_lists_the_scripts_of_the_role(): void
    {
        Script::firstWhere('name', 'production')->update(['allowed_roles' => 'admin', 'description' => 'Public website']);

        $this->signIn(role: Role::Admin)->get('/admin/deploy')->assertSeeInOrder(['Staging', 'Production', 'Public website']);
        $this->signIn(role: Role::Developer)->get('/admin/deploy')->assertSee('Staging')->assertDontSee('Public website');
        $this->signIn(role: Role::Reader)->get('/admin/deploy')->assertForbidden();
    }

    public function test_scripts_are_executed_by_the_queue(): void
    {
        Queue::fake();
        $this->signIn()->execute('staging')->assertRedirect('/admin/history/1');

        $execution = Execution::sole();
        $this->assertSame([ExecutionStatus::Queued, 'staging', 'Jane Doe'], [$execution->status, $execution->action, $execution->user->name]);
        Queue::assertPushed(ExecuteScript::class, fn (ExecuteScript $job): bool => $job->script->name === 'staging' && $job->tries === 1 && $job->timeout > 300);
    }

    public function test_the_result_is_recorded(): void
    {
        $this->expectScript('deploy.sh staging');
        $this->signIn()->execute('staging');
        $this->assertSame([ExecutionStatus::Succeeded, 0, 'done'], array_values(Execution::sole()->only(['status', 'exit_code', 'output'])));

        $this->expectScript('deploy.sh https://example.com', false);
        $this->execute('production');
        $this->assertSame(ExecutionStatus::Failed, Execution::latest('id')->first()->status);
    }

    public function test_the_command_is_executed_without_a_shell(): void
    {
        Script::firstWhere('name', 'staging')->update(['command' => 'echo "$HOME" && echo \'a  b\'']);

        $this->signIn()->execute('staging');

        $this->assertSame("\$HOME && echo a  b\n", Execution::sole()->output);
    }

    public function test_unknown_commands_fail(): void
    {
        Script::firstWhere('name', 'staging')->update(['command' => '/does/not/exist']);

        $this->signIn()->execute('staging');

        $this->assertSame(ExecutionStatus::Failed, Execution::sole()->status);
    }

    public function test_a_flag_is_created(): void
    {
        $path = sys_get_temp_dir().'/deploy-source-'.uniqid().'.flag';
        Script::firstWhere('name', 'staging')->update(['type' => 'flag', 'flag_path' => $path]);

        $this->signIn()->execute('staging');
        $this->assertSame('staging', json_decode((string) file_get_contents($path), true)['script']);
        $this->assertSame("Created the flag $path.\n", Execution::sole()->output);

        $this->execute('staging');
        $this->assertStringContainsString('already exists', Execution::latest('id')->first()->output);
        unlink($path);

        Script::firstWhere('name', 'staging')->update(['flag_path' => '/does/not/exist.flag']);
        $this->execute('staging');
        $this->assertSame(ExecutionStatus::Failed, Execution::latest('id')->first()->status);
    }

    public function test_locked_scripts_show_the_reason_and_can_not_be_executed(): void
    {
        $this->expectNoScript();
        Carbon::setTestNow('2026-03-06 12:00:00'); // Friday
        Script::firstWhere('name', 'staging')->update(['allowed_weekdays' => [1, 2, 3, 4]]);
        Script::firstWhere('name', 'production')->update(['is_active' => false]);
        $this->signIn();

        $this->get('/admin/deploy')->assertSee('Locked on Fridays')->assertSee('Disabled');
        foreach (Script::all() as $script) {
            Livewire::test(Deploy::class)->mountAction('execute', ['script' => $script->id])->call('callMountedAction');
        }

        $this->assertDatabaseCount('executions', 0);
    }

    public function test_scripts_of_other_roles_can_not_be_executed(): void
    {
        $this->expectNoScript();
        $script = Script::firstWhere('name', 'production');
        $script->update(['allowed_roles' => 'admin']);

        $this->signIn(role: Role::Developer);
        Livewire::test(Deploy::class)->call('mountAction', 'execute', ['script' => $script->id])->assertForbidden();
    }

    public function test_critical_scripts_require_a_confirmation_and_a_recent_login(): void
    {
        Script::firstWhere('name', 'production')->update(['requires_confirmation' => true]);
        $this->signIn();

        Livewire::test(Deploy::class)
            ->mountAction('execute', ['script' => Script::firstWhere('name', 'production')->id])
            ->assertActionMounted('execute')
            ->assertMountedActionModalSee('This action is critical.');
        $this->assertDatabaseCount('executions', 0);

        $this->travel(16)->minutes();
        $this->execute('production')->assertRedirect('/admin/confirm-login');
        $this->assertSame(url('/admin/deploy'), session('url.intended'));
        $this->assertDatabaseCount('executions', 0);

        $this->travelBack();
        $this->expectScript('deploy.sh https://example.com');
        $this->execute('production');
        $this->assertDatabaseCount('executions', 1);
    }

    public function test_the_queue_waits_longer_than_the_job(): void
    {
        $job = new ExecuteScript(Script::firstOrFail(), new Execution);

        $this->assertGreaterThan($job->timeout, config('queue.connections.database.retry_after'));
        $this->assertGreaterThan($job->timeout, config('queue.connections.redis.retry_after'));
    }

    public function test_other_scripts_are_executed_without_a_dialog(): void
    {
        $this->expectScript('deploy.sh staging');
        $this->signIn();

        Livewire::test(Deploy::class)
            ->mountAction('execute', ['script' => Script::firstWhere('name', 'staging')->id])
            ->assertActionNotMounted('execute');

        $this->assertDatabaseCount('executions', 1);
    }

    public function test_an_aborted_job_is_recorded_as_failure(): void
    {
        $execution = Execution::create(['action' => 'staging', 'status' => ExecutionStatus::Running, 'started_at' => now()]);

        (new ExecuteScript(Script::firstWhere('name', 'staging'), $execution))->failed();

        $this->assertSame(ExecutionStatus::Failed, $execution->refresh()->status);
    }
}
