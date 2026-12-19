<?php

namespace Tests;

use App\Enums\Role;
use App\Filament\Pages\Deploy;
use App\Models\Script;
use App\Models\User;
use App\Support\ScriptRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Mockery\MockInterface;
use Symfony\Component\Process\Process;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $createScripts = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->createScripts) {
            Script::withoutEvents(function (): void {
                Script::factory()->create(['name' => 'staging', 'label' => 'Staging', 'command' => 'deploy.sh staging', 'sort_order' => 1]);
                Script::factory()->create(['name' => 'production', 'label' => 'Production', 'command' => 'deploy.sh https://example.com', 'sort_order' => 2]);
            });
        }

        Http::fake();
        $this->withoutVite();
    }

    /**
     * Replace the fake that answers all requests.
     *
     * @param  array<string, mixed>  $responses
     */
    protected function fakeHttp(array $responses): void
    {
        Http::swap(new Factory);
        Http::fake($responses + ['*' => Http::response([], 404)]);
    }

    protected function signIn(string $email = 'jane@example.com', Role $role = Role::Admin): self
    {
        $this->withSession(['login.at' => now()->getTimestamp(), 'login.provider' => 'bitbucket']);

        $user = User::firstWhere('email', $email) ?? User::factory()->create(['name' => 'Jane Doe', 'email' => $email]);
        $user->forceFill(['role' => $role])->save();

        return $this->actingAs($user);
    }

    /**
     * Press the button of a script in the admin panel.
     *
     * @return Testable<Deploy>
     */
    protected function execute(string $name): Testable
    {
        return Livewire::test(Deploy::class)->callAction('execute', arguments: ['script' => Script::withTrashed()->firstWhere('name', $name)?->id]);
    }

    protected function expectScript(string $command, bool $successful = true): void
    {
        $process = \Mockery::mock(Process::class, [
            'isSuccessful' => $successful, 'getOutput' => 'done', 'getErrorOutput' => '', 'getExitCode' => $successful ? 0 : 1,
        ]);

        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldReceive('run')->once()
            ->withArgs(fn (Script $script): bool => $script->command === $command)
            ->andReturnUsing(function (Script $script, callable $onOutput) use ($process) {
                $onOutput('done');

                return $process;
            }));
    }

    protected function expectNoScript(): void
    {
        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldNotReceive('run'));
    }
}
