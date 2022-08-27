<?php

namespace Tests\Feature\Login;

use App\Models\User;

class GitHubLoginTest extends LoginTestCase
{
    protected string $provider = 'github';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.github' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/login/callback/github']]);
        $this->configure(['allowed_domains' => 'example.com']);
    }

    public function test_the_user_is_redirected_to_github()
    {
        $location = $this->get('/login/redirect/github')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://github.com/login/oauth/authorize', $location);
        $this->assertStringContainsString('scope=user%3Aemail&', $location);
    }

    public function test_allowed_users_can_sign_in()
    {
        $this->fakeIdentity();

        $this->assertLoginAccepted();
    }

    public function test_other_users_are_rejected()
    {
        $this->fakeIdentity('jane@other.test');

        $this->assertLoginRejected();
    }

    public function test_the_provider_is_disabled_by_default()
    {
        $this->configure(['enabled' => false]);

        $this->get('/login/callback/github')->assertNotFound();
    }

    public function test_the_account_is_linked_to_an_existing_user()
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $this->fakeIdentity();

        $this->assertLoginAccepted();
        $this->assertAuthenticatedAs($user);
    }
}
