<?php

namespace Tests\Feature\Login;

use Illuminate\Support\Facades\Http;

class GitLabLoginTest extends LoginTestCase
{
    protected string $provider = 'gitlab';

    private array $confirmed = ['confirmed_at' => '2022-01-01T00:00:00Z'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gitlab' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/callback', 'host' => 'https://git.example.com']]);
        $this->configure(['allowed_domains' => 'example.com', 'allowed_groups' => null]);
    }

    public function test_the_user_is_redirected_to_the_configured_instance(): void
    {
        $location = $this->get('/login/redirect/gitlab')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://git.example.com/oauth/authorize', $location);
        $this->assertStringNotContainsString('openid', $location);

        $this->configure(['allowed_groups' => 'zhylon']);
        $this->assertStringContainsString('openid', $this->get('/login/redirect/gitlab')->headers->get('Location'));
    }

    public function test_allowed_users_can_sign_in(): void
    {
        $this->fakeIdentity('jane@example.com', $this->confirmed);

        $this->assertLoginAccepted();
    }

    public function test_unconfirmed_addresses_are_rejected(): void
    {
        $this->configure(['allowed_users' => 'jane@example.com']);
        $this->fakeIdentity('jane@example.com', ['confirmed_at' => null]);

        $this->assertLoginRejected();
    }

    public function test_group_members_can_sign_in(): void
    {
        $this->configure(['allowed_domains' => null, 'allowed_groups' => 'zhylon/deployers']);
        $this->fakeHttp(['git.example.com/oauth/userinfo' => Http::response(['groups' => ['Zhylon', 'Zhylon/Deployers']])]);
        $this->fakeIdentity('jane@private.test', $this->confirmed);

        $this->assertLoginAccepted();
    }

    public function test_other_users_are_rejected(): void
    {
        $this->configure(['allowed_domains' => null, 'allowed_groups' => 'zhylon/deployers']);
        $this->fakeIdentity('jane@example.com', $this->confirmed);

        $this->fakeHttp(['git.example.com/oauth/userinfo' => Http::response(['groups' => ['zhylon']])]);
        $this->assertLoginRejected();

        $this->fakeHttp([]);
        $this->assertLoginRejected();
    }

    public function test_the_provider_can_be_disabled(): void
    {
        $this->configure(['enabled' => false]);

        $this->get('/login/redirect/gitlab')->assertNotFound();
    }
}
