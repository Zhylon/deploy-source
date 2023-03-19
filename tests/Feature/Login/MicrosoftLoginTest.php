<?php

namespace Tests\Feature\Login;

class MicrosoftLoginTest extends LoginTestCase
{
    protected string $provider = 'microsoft';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.microsoft' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/callback', 'tenant' => 'zhylon.test']]);
        $this->configure(['allowed_groups' => null]);
    }

    public function test_the_user_is_redirected_to_the_tenant(): void
    {
        $location = $this->get('/login/redirect/microsoft')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://login.microsoftonline.com/zhylon.test/oauth2/v2.0/authorize', $location);
    }

    public function test_users_of_the_tenant_can_sign_in(): void
    {
        $this->fakeIdentity();

        $this->assertLoginAccepted();
    }

    public function test_multi_tenant_endpoints_are_rejected(): void
    {
        $this->configure(['allowed_domains' => 'example.com', 'allowed_users' => 'jane@example.com']);
        $this->fakeIdentity();

        foreach (['common', 'organizations', null] as $tenant) {
            config(['services.microsoft.tenant' => $tenant]);
            $this->assertLoginRejected();
        }
    }

    public function test_the_domain_can_be_restricted(): void
    {
        $this->configure(['allowed_domains' => 'other.test']);
        $this->fakeIdentity();

        $this->assertLoginRejected();
    }

    public function test_group_members_can_sign_in(): void
    {
        $this->configure(['allowed_groups' => 'AAAA-1111']);
        $this->fakeIdentity('jane@example.com', [], ['groups' => ['aaaa-1111']]);

        $this->assertLoginAccepted();
    }

    public function test_users_without_the_group_are_rejected(): void
    {
        $this->configure(['allowed_groups' => 'aaaa-1111']);
        $this->fakeIdentity('jane@example.com', [], ['groups' => ['bbbb-2222']]);

        $this->assertLoginRejected();
    }

    public function test_the_provider_can_be_disabled(): void
    {
        $this->configure(['enabled' => false]);

        $this->get('/login/redirect/microsoft')->assertNotFound();
    }
}
