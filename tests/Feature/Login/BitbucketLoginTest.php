<?php

namespace Tests\Feature\Login;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;

class BitbucketLoginTest extends LoginTestCase
{
    protected string $provider = 'bitbucket';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configure(['allowed_domains' => 'example.com;zhylon.test']);
    }

    public function test_the_login_page_only_shows_enabled_providers(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee(route('login.redirect', 'bitbucket'));

        $this->configure(['enabled' => 'false']);
        $this->get('/admin/login')->assertOk()->assertDontSee(route('login.redirect', 'bitbucket'));
        $this->get('/login/redirect/bitbucket')->assertNotFound();
        $this->get('/login/callback/bitbucket')->assertNotFound();
        $this->get('/login/redirect/unknown')->assertNotFound();
    }

    public function test_the_user_is_redirected_to_bitbucket(): void
    {
        config(['services.bitbucket' => ['client_id' => 'id', 'client_secret' => 'secret', 'redirect' => '/login/callback']]);

        $response = $this->get('/login/redirect/bitbucket')->assertRedirect();

        $this->assertStringStartsWith('https://bitbucket.org/site/oauth2/authorize', $response->headers->get('Location'));
    }

    public function test_users_of_an_allowed_domain_can_sign_in(): void
    {
        $this->fakeIdentity('jane@Example.com');

        $this->assertLoginAccepted();
        $this->assertDatabaseHas('users', ['name' => 'Jane Doe', 'email' => 'jane@example.com']);
    }

    public function test_the_old_callback_url_still_works(): void
    {
        $this->fakeIdentity();

        $this->get('/login/callback')->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_listed_users_can_sign_in(): void
    {
        $this->configure(['allowed_domains' => 'other.test', 'allowed_users' => 'joe@example.com, Jane@example.com']);
        $this->fakeIdentity();

        $this->assertLoginAccepted();
    }

    public function test_other_users_are_rejected_and_logged(): void
    {
        Log::shouldReceive('channel')->once()->with('logins')->andReturnSelf();
        Log::shouldReceive('warning')->once()->withArgs(fn ($message, $context): bool => $context['email'] === 'jane@example.com.evil.test');
        $this->fakeIdentity('jane@example.com.evil.test');

        $this->assertLoginRejected();
    }

    public function test_nobody_can_sign_in_without_a_restriction(): void
    {
        $this->configure(['allowed_domains' => ' ; ']);
        $this->fakeIdentity();

        $this->assertLoginRejected();
    }

    public function test_a_failed_login_returns_to_the_login_page(): void
    {
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->andReturn($driver);

        $this->assertLoginRejected();
    }

    public function test_the_identity_is_recognized_after_the_email_address_changed(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com']);
        $user->socialAccounts()->create(['provider' => 'bitbucket', 'provider_user_id' => '1234']);
        $this->fakeIdentity();

        $this->assertLoginAccepted();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public function test_an_existing_user_with_the_same_email_address_is_linked(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);
        $user->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => '99']);
        $this->fakeIdentity();

        $this->assertLoginAccepted();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(2, $user->socialAccounts()->count());
    }

    public function test_new_users_can_require_an_approval(): void
    {
        config(['login.require_approval' => true]);
        $this->fakeIdentity();

        $this->get('/login/callback/bitbucket')->assertRedirect('/admin');
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/deploy')->assertForbidden();

        $this->artisan('user:approve', ['email' => 'jane@example.com'])->assertSuccessful();
        auth()->user()->refresh();
        $this->get('/admin')->assertOk();

        $this->artisan('user:approve', ['email' => 'nobody@example.com'])->assertFailed();
    }

    public function test_users_can_sign_out(): void
    {
        $this->signIn()->post('/admin/logout')->assertRedirect('/admin/login');

        $this->assertGuest();
    }
}
