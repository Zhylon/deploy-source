<?php

namespace Tests\Feature\Login;

use Illuminate\Support\Facades\Http;

class GiteaLoginTest extends LoginTestCase
{
    protected string $provider = 'gitea';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gitea' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/callback', 'instance_uri' => 'https://git.example.com/']]);
        $this->configure(['allowed_domains' => 'example.com', 'allowed_organizations' => null]);
    }

    private function fakeApi(bool $verified = true, array $organizations = []): void
    {
        $this->fakeHttp([
            'git.example.com/api/v1/user/emails' => Http::response([['email' => 'jane@example.com', 'verified' => $verified, 'primary' => true]]),
            'git.example.com/api/v1/user/orgs*' => Http::response(array_map(fn ($name): array => ['username' => $name], $organizations)),
        ]);
    }

    public function test_the_user_is_redirected_to_the_instance(): void
    {
        $location = $this->get('/login/redirect/gitea')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://git.example.com/login/oauth/authorize', $location);
    }

    public function test_the_displayed_name_can_be_changed(): void
    {
        config(['login.providers.gitea.label' => 'Codeberg']);

        $this->get('/admin/login')->assertSee('Sign in with Codeberg');
    }

    public function test_allowed_users_can_sign_in(): void
    {
        $this->fakeApi();
        $this->fakeIdentity();

        $this->assertLoginAccepted();
    }

    public function test_unverified_addresses_are_rejected(): void
    {
        $this->fakeApi(verified: false);
        $this->fakeIdentity();

        $this->assertLoginRejected();
    }

    public function test_the_login_is_rejected_if_the_api_is_not_available(): void
    {
        $this->fakeHttp([]);
        $this->fakeIdentity();

        $this->assertLoginRejected();
    }

    public function test_the_login_can_be_restricted_to_an_organization(): void
    {
        $this->configure(['allowed_domains' => null, 'allowed_organizations' => 'zhylon']);
        $this->fakeIdentity();

        $this->fakeApi(organizations: ['other']);
        $this->assertLoginRejected();

        $this->fakeApi(organizations: ['other', 'Zhylon']);
        $this->assertLoginAccepted();
    }

    public function test_the_provider_can_be_disabled(): void
    {
        $this->configure(['enabled' => false]);

        $this->get('/login/redirect/gitea')->assertNotFound();
    }
}
