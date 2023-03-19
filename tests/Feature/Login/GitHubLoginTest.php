<?php

namespace Tests\Feature\Login;

use App\Models\User;
use Illuminate\Support\Facades\Http;

class GitHubLoginTest extends LoginTestCase
{
    protected string $provider = 'github';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.github' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/login/callback/github']]);
        $this->configure(['allowed_domains' => 'example.com']);
    }

    public function test_the_user_is_redirected_to_github(): void
    {
        $location = $this->get('/login/redirect/github')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://github.com/login/oauth/authorize', $location);
        $this->assertStringContainsString('scope=user%3Aemail&', $location);
    }

    public function test_allowed_users_can_sign_in(): void
    {
        $this->fakeIdentity();

        $this->assertLoginAccepted();
    }

    public function test_other_users_are_rejected(): void
    {
        $this->fakeIdentity('jane@other.test');

        $this->assertLoginRejected();
    }

    public function test_the_provider_is_disabled_by_default(): void
    {
        $this->configure(['enabled' => false]);

        $this->get('/login/callback/github')->assertNotFound();
    }

    public function test_the_account_is_linked_to_an_existing_user(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $this->fakeIdentity();

        $this->assertLoginAccepted();
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_organization_scope_is_requested_if_needed(): void
    {
        $this->configure(['allowed_organizations' => 'zhylon']);

        $this->assertStringContainsString('read%3Aorg', $this->get('/login/redirect/github')->headers->get('Location'));
    }

    public function test_active_members_of_an_organization_can_sign_in(): void
    {
        $this->configure(['allowed_organizations' => 'other, Zhylon']);
        $this->fakeHttp(['api.github.com/user/memberships/orgs/zhylon' => Http::response(['state' => 'active'])]);
        $this->fakeIdentity('jane@private.test');

        $this->assertLoginAccepted();
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer token'));
    }

    public function test_invited_and_unknown_users_are_rejected(): void
    {
        $this->configure(['allowed_organizations' => 'zhylon']);
        $this->fakeHttp(['api.github.com/user/memberships/orgs/zhylon' => Http::response(['state' => 'pending'])]);
        $this->fakeIdentity();
        $this->assertLoginRejected();

        $this->fakeHttp([]);
        $this->assertLoginRejected();
    }

    public function test_all_restrictions_have_to_be_fulfilled(): void
    {
        $this->configure(['allowed_domains' => 'example.com', 'allowed_organizations' => 'zhylon', 'allowed_teams' => 'zhylon/deployers']);
        $this->fakeIdentity();

        $this->fakeHttp(['api.github.com/user/memberships/orgs/zhylon' => Http::response(['state' => 'active'])]);
        $this->assertLoginRejected();

        $this->fakeHttp([
            'api.github.com/user/memberships/orgs/zhylon' => Http::response(['state' => 'active']),
            'api.github.com/orgs/zhylon/teams/deployers/memberships/jane' => Http::response(['state' => 'active']),
        ]);
        $this->assertLoginAccepted();
    }
}
