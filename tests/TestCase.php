<?php

namespace Tests;

use App\Models\User;
use App\Support\ScriptRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Symfony\Component\Process\Process;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'deployment.user_domain' => 'example.com',
            'deployment.sources' => 'null:Select Environment;staging:Staging;production:Production;broken:No script',
            'deployment.scripts' => 'staging:deploy.sh staging;production:deploy.sh https://example.com',
            'deployment.deploy_limitation' => 'mon,tue,wed,thu,fri,sat,sun',
        ]);

        Http::fake();
    }

    protected function signIn(string $email = 'jane@example.com'): self
    {
        $user = new User();
        $user->name = 'Jane Doe';
        $user->email = $email;

        return $this->withSession(['user' => $user]);
    }

    protected function expectScript(string $command, bool $successful = true): void
    {
        $process = \Mockery::mock(Process::class, [
            'isSuccessful' => $successful, 'getOutput' => 'done', 'getErrorOutput' => '',
        ]);

        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldReceive('run')->once()->with($command)->andReturn($process));
    }

    protected function expectNoScript(): void
    {
        $this->mock(ScriptRunner::class, fn (MockInterface $mock) => $mock->shouldNotReceive('run'));
    }
}
