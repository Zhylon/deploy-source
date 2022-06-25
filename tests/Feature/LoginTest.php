<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class LoginTest extends TestCase
{
    private function fakeBitbucketUser(string $email): void
    {
        $user = (new SocialiteUser())->map(['id' => '{1234}', 'name' => 'Jane Doe', 'email' => $email])->setToken('token');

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

        $this->assertDatabaseHas('users', ['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $this->assertDatabaseHas('social_accounts', ['provider' => 'bitbucket', 'provider_user_id' => '{1234}']);
    }

    public function test_the_identity_is_recognized_after_the_email_address_changed()
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        $user->socialAccounts()->create(['provider' => 'bitbucket', 'provider_user_id' => '{1234}']);
        $this->fakeBitbucketUser('jane@example.com');

        $this->get('/login/callback');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public function test_an_existing_user_with_the_same_email_address_is_linked()
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $this->fakeBitbucketUser('jane@example.com');

        $this->get('/login/callback');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, $user->socialAccounts()->count());
    }

    public function test_users_can_sign_out()
    {
        $this->signIn()->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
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
        $this->signIn('invalid@other.test')->get('/')->assertForbidden();
    }
}
