<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DeployTest extends TestCase
{
    public function test_guests_are_redirected_to_the_login(): void
    {
        $this->get('/')->assertRedirect('/login');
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
}
