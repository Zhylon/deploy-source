<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeployTest extends TestCase
{
    public function test_guests_are_redirected_to_the_login(): void
    {
        $this->expectNoScript();

        $this->get('/')->assertRedirect('/login');
        $this->post('/', ['environment' => 'staging'])->assertRedirect('/login');
    }

    /**
     * @return array<string, mixed>
     */
    private function vueProps(TestResponse $response, string $name): array
    {
        $this->assertSame(1, preg_match('/data-vue="'.$name.'" data-props="([^"]*)"/', $response->assertOk()->getContent(), $matches));

        return json_decode(html_entity_decode($matches[1], ENT_QUOTES), true);
    }

    private function fakeCommits(): void
    {
        $this->fakeHttp([
            'api.bitbucket.org/*' => Http::response(['values' => [[
                'hash' => 'abc1234def', 'message' => "Fix <b>it</b>\n", 'date' => '2022-04-01T10:00:00+00:00', 'parents' => [],
                'author' => ['raw' => 'Jane'], 'links' => ['html' => ['href' => 'https://bitbucket.org/commit']],
            ]]]),
            'example.com/version' => Http::response(['commit' => 'abc1234']),
        ]);
        config(['deployment.remote_version_url' => 'https://example.com/version']);
    }

    public function test_the_page_lists_the_actions(): void
    {
        config(['deployment.critical_actions' => 'production', 'deployment.descriptions' => 'staging:Only: for tests']);

        $props = $this->vueProps($this->signIn()->get('/?environment=staging'), 'ActionList');

        $this->assertSame([
            ['key' => 'staging', 'label' => 'Staging', 'description' => 'Only: for tests', 'critical' => false],
            ['key' => 'production', 'label' => 'Production', 'description' => '', 'critical' => true],
        ], $props['actions']);
        $this->assertSame('staging', $props['selected']);
        $this->assertSame('cards', $props['defaultView']);
    }

    public function test_the_page_lists_the_commits(): void
    {
        $this->fakeCommits();
        $response = $this->signIn()->get('/')->assertDontSee('<b>it</b>', false);

        $expected = [[
            'sha' => 'abc1234def', 'message' => 'Fix <b>it</b>', 'author' => 'Jane', 'date' => '2022-04-01T10:00:00+00:00',
            'url' => 'https://bitbucket.org/commit', 'merge' => false, 'deployed' => true,
        ]];
        $this->assertSame($expected, $this->vueProps($response, 'CommitList')['commits']);
        $this->getJson('/commits?page=2')->assertOk()->assertExactJson(['data' => $expected]);
    }

    public function test_guests_can_not_load_the_commits(): void
    {
        $this->getJson('/commits')->assertUnauthorized();
    }

    public function test_the_selected_script_is_executed(): void
    {
        $this->expectScript('deploy.sh staging');

        $this->signIn()->post('/', ['environment' => 'staging'])->assertRedirect('/')->assertSessionHas('success');
    }

    public function test_commands_may_contain_colons(): void
    {
        $this->expectScript('deploy.sh https://example.com');

        $this->signIn()->post('/', ['environment' => 'production'])->assertSessionHas('success');
    }

    public function test_a_failing_script_is_reported(): void
    {
        $this->expectScript('deploy.sh staging', false);

        $this->signIn()->post('/', ['environment' => 'staging'])->assertSessionHasErrors('deploy');
    }

    #[DataProvider('invalidEnvironments')]
    public function test_invalid_environments_are_rejected($environment): void
    {
        $this->expectNoScript();

        $this->signIn()->post('/', ['environment' => $environment])->assertSessionHasErrors('environment');
    }

    public static function invalidEnvironments(): array
    {
        return [[null], ['null'], ['unknown'], ['broken']];
    }

    public function test_the_weekday_limitation_blocks_deployments(): void
    {
        config(['deployment.deploy_limitation' => 'mon, tue']);
        Carbon::setTestNow('2022-04-29 12:00:00'); // Friday
        $this->expectNoScript();

        $this->signIn()->get('/')->assertSee('You can not deploy your source today')->assertDontSee('ActionList');
        $this->signIn()->post('/', ['environment' => 'staging'])->assertSessionHasErrors('deploy');
    }

    public function test_the_weekday_limitation_allows_configured_days(): void
    {
        config(['deployment.deploy_limitation' => 'mon, tue']);
        Carbon::setTestNow('2022-04-26 12:00:00'); // Tuesday
        $this->expectScript('deploy.sh staging');

        $this->signIn()->post('/', ['environment' => 'staging'])->assertSessionHas('success');
    }
}
