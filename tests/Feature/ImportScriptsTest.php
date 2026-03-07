<?php

namespace Tests\Feature;

use App\Enums\ScriptRoles;
use App\Enums\ScriptType;
use App\Models\Script;
use App\Support\CommandLine;
use Tests\TestCase;

class ImportScriptsTest extends TestCase
{
    protected bool $createScripts = false;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'deployment.import.sources' => 'null:Select Environment;production:Production;staging:Staging;broken:No script',
            'deployment.import.scripts' => 'staging:deploy.sh staging;production:cd /srv && ./deploy.sh \'my app\' https://example.com;nightly-build:build.sh',
            'deployment.import.descriptions' => 'staging:Only: for tests',
            'deployment.import.critical_actions' => 'production',
            'deployment.import.limitation' => 'tue, mon,Fri,unknown',
        ]);
    }

    public function test_the_scripts_are_imported(): void
    {
        $this->artisan('scripts:import-env')->assertSuccessful();

        $this->assertSame(['production', 'staging', 'nightly-build'], Script::orderBy('sort_order')->pluck('name')->all());

        $staging = Script::firstWhere('name', 'staging');
        $this->assertSame(['Staging', 'Only: for tests', 'deploy.sh staging', false, true], [
            $staging->label, $staging->description, $staging->command, $staging->requires_confirmation, $staging->is_active,
        ]);
        $this->assertSame([ScriptType::Execute, ScriptRoles::AdminAndDeveloper, [1, 2, 5]], [$staging->type, $staging->allowed_roles, $staging->allowed_weekdays]);

        $this->assertTrue(Script::firstWhere('name', 'production')->requires_confirmation);
        $this->assertSame('Nightly Build', Script::firstWhere('name', 'nightly-build')->label);
    }

    public function test_commands_with_shell_syntax_keep_working(): void
    {
        $this->artisan('scripts:import-env');

        $this->assertSame(
            ['sh', '-c', 'cd /srv && ./deploy.sh \'my app\' https://example.com'],
            CommandLine::parse(Script::firstWhere('name', 'production')->command)
        );
    }

    public function test_existing_scripts_are_not_changed(): void
    {
        Script::factory()->create(['name' => 'staging', 'command' => 'changed.sh'])->delete();

        $this->artisan('scripts:import-env')->expectsOutputToContain('Skipped "staging"')->assertSuccessful();
        $this->artisan('scripts:import-env')->assertSuccessful();

        $this->assertSame(3, Script::withTrashed()->count());
        $this->assertSame('changed.sh', Script::withTrashed()->firstWhere('name', 'staging')->command);
    }

    public function test_an_empty_configuration_is_reported(): void
    {
        config(['deployment.import.scripts' => '']);

        $this->artisan('scripts:import-env')->expectsOutputToContain('There are no scripts')->assertSuccessful();
        $this->assertDatabaseCount('scripts', 0);
    }
}
