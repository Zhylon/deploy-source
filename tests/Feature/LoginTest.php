<?php

namespace Tests\Feature;

use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private function fakeBitbucketUser(string $email): void
    {
        $user = (new SocialiteUser())->map(['name' => 'Jane Doe', 'email' => $email])->setToken('token');

        Socialite::shouldReceive('driver->user')->andReturn($user);
    }

    public function test_the_login_page_links_to_bitbucket()
    {
        $this->get('/login')->assertOk()->assertSee(route('login.redirect'));
    }

    public function test_the_user_is_redirected_to_bitbucket()
    {
        config(['services.bitbucket' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => 'http://localhost/login/callback']]);

        $response = $this->get('/login/redirect')->assertRedirect();

        $this->assertStringStartsWith('https://bitbucket.org/site/oauth2/authorize', $response->headers->get('Location'));
    }

    public function test_users_of_an_allowed_domain_can_sign_in()
    {
        $this->fakeBitbucketUser('jane@Example.com');

        $this->get('/login/callback')->assertRedirect(route('index'));
        $this->get('/')->assertOk();
    }

    public function test_users_of_another_domain_are_rejected()
    {
        $this->fakeBitbucketUser('jane@example.com.evil.test');

        $this->get('/login/callback');
        $this->get('/')->assertForbidden();
    }

    public function test_nobody_is_allowed_without_a_configured_domain()
    {
        config(['deployment.user_domain' => ' ; ']);

        $this->signIn()->get('/')->assertForbidden();
        $this->signIn('invalid')->get('/')->assertForbidden();
    }
}
