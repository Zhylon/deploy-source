<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use App\Support\ScriptRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Symfony\Component\Process\Process;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'deployment.sources' => 'null:Select Environment;staging:Staging;production:Production;broken:No script',
            'deployment.scripts' => 'staging:deploy.sh staging;production:deploy.sh https://example.com',
            'deployment.deploy_limitation' => 'mon,tue,wed,thu,fri,sat,sun',
        ]);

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

    protected function expectScript(string $command, bool $successful = true): void
    {
        $process = \Mockery::mock(Process::class, [
            'isSuccessful' => $successful, 'getOutput' => 'done', 'getErrorOutput' => '', 'getExitCode' => $successful ? 0 : 1,
        ]);

        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldReceive('run')->once()
            ->withArgs(fn (string $actual) => $actual === $command)
            ->andReturnUsing(function (string $command, callable $onOutput) use ($process) {
                $onOutput('done');

                return $process;
            }));
    }

    protected function expectNoScript(): void
    {
        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldNotReceive('run'));
    }
}
