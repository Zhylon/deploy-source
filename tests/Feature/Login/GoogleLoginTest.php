<?php

namespace Tests\Feature\Login;

use PHPUnit\Framework\Attributes\DataProvider;

class GoogleLoginTest extends LoginTestCase
{
    protected string $provider = 'google';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/callback']]);
        $this->configure(['allowed_domains' => 'example.com']);
    }

    public function test_the_workspace_domain_is_preselected(): void
    {
        $location = $this->get('/login/redirect/google')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', $location);
        $this->assertStringContainsString('hd=example.com', $location);

        $this->configure(['allowed_domains' => 'example.com,zhylon.test']);
        $this->assertStringContainsString('hd=%2A', $this->get('/login/redirect/google')->headers->get('Location'));

        $this->configure(['allowed_domains' => 'example.com', 'allowed_users' => 'jane@gmail.test']);
        $this->assertStringNotContainsString('hd=', $this->get('/login/redirect/google')->headers->get('Location'));
    }

    public function test_users_of_the_workspace_can_sign_in(): void
    {
        $this->fakeIdentity('jane@example.com', ['email_verified' => true, 'hd' => 'example.com']);

        $this->assertLoginAccepted();
    }

    #[DataProvider('rejectedIdentities')]
    public function test_other_users_are_rejected(string $email, array $raw): void
    {
        $this->fakeIdentity($email, $raw);

        $this->assertLoginRejected();
    }

    public static function rejectedIdentities(): array
    {
        return [
            'private account with a foreign address' => ['jane@example.com', ['email_verified' => true]],
            'other workspace' => ['jane@other.test', ['email_verified' => true, 'hd' => 'other.test']],
            'unverified address' => ['jane@example.com', ['email_verified' => false, 'hd' => 'example.com']],
        ];
    }

    public function test_the_provider_can_be_disabled(): void
    {
        $this->configure(['enabled' => false]);

        $this->get('/login/redirect/google')->assertNotFound();
    }
}
