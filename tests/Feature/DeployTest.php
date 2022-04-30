<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeployTest extends TestCase
{
    public function test_guests_are_redirected_to_the_login()
    {
        $this->expectNoScript();

        $this->get('/')->assertRedirect('/login');
        $this->post('/', ['environment' => 'staging'])->assertRedirect('/login');
    }

    public function test_the_page_lists_environments_and_commits()
    {
        Http::swap(new Factory());
        Http::fake(['api.bitbucket.org/*' => Http::response(['values' => [[
            'hash' => 'abc1234def', 'message' => 'Fix <b>it</b>', 'date' => '2022-04-01T10:00:00+00:00', 'parents' => [],
            'author' => ['raw' => 'Jane'], 'links' => ['html' => ['href' => 'https://bitbucket.org/commit']],
        ]]])]);

        $this->signIn()->get('/')->assertOk()->assertSee('Production')->assertSee('abc1234')->assertSee('Fix <b>it</b>');
    }

    public function test_the_selected_script_is_executed()
    {
        $this->expectScript('deploy.sh staging');

        $this->signIn()->post('/', ['environment' => 'staging'])->assertRedirect('/')->assertSessionHas('success');
    }

    public function test_commands_may_contain_colons()
    {
        $this->expectScript('deploy.sh https://example.com');

        $this->signIn()->post('/', ['environment' => 'production'])->assertSessionHas('success');
    }

    public function test_a_failing_script_is_reported()
    {
        $this->expectScript('deploy.sh staging', false);

        $this->signIn()->post('/', ['environment' => 'staging'])->assertSessionHasErrors('deploy');
    }

    /** @dataProvider invalidEnvironments */
    public function test_invalid_environments_are_rejected($environment)
    {
        $this->expectNoScript();

        $this->signIn()->post('/', ['environment' => $environment])->assertSessionHasErrors('environment');
    }

    public static function invalidEnvironments(): array
    {
        return [[null], ['null'], ['unknown'], ['broken']];
    }

    public function test_the_weekday_limitation_blocks_deployments()
    {
        config(['deployment.deploy_limitation' => 'mon, tue']);
        Carbon::setTestNow('2022-04-29 12:00:00'); // Friday
        $this->expectNoScript();

        $this->signIn()->get('/')->assertSee('You can not deploy your source today')->assertDontSee('Update Environment');
        $this->signIn()->post('/', ['environment' => 'staging'])->assertSessionHasErrors('deploy');
    }

    public function test_the_weekday_limitation_allows_configured_days()
    {
        config(['deployment.deploy_limitation' => 'mon, tue']);
        Carbon::setTestNow('2022-04-26 12:00:00'); // Tuesday
        $this->expectScript('deploy.sh staging');

        $this->signIn()->post('/', ['environment' => 'staging'])->assertSessionHas('success');
    }
}
