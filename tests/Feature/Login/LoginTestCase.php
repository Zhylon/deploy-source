<?php

namespace Tests\Feature\Login;

use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

abstract class LoginTestCase extends TestCase
{
    protected string $provider;

    /**
     * @param  array<string, mixed>  $config
     */
    protected function configure(array $config): void
    {
        foreach ($config + ['enabled' => true, 'allowed_domains' => null, 'allowed_users' => null] as $key => $value) {
            config(["login.providers.$this->provider.$key" => $value]);
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    protected function fakeIdentity(string $email = 'jane@example.com', array $raw = []): SocialiteUser
    {
        $user = (new SocialiteUser())
            ->setRaw($raw)
            ->map(['id' => '1234', 'nickname' => 'jane', 'name' => 'Jane Doe', 'email' => $email])
            ->setToken('token');

        Socialite::shouldReceive('driver')->with($this->provider)->andReturn(Mockery::mock(Provider::class, ['user' => $user]));

        return $user;
    }

    protected function assertLoginAccepted(): void
    {
        $this->get("/login/callback/$this->provider")->assertRedirect(route('index'));
        $this->assertAuthenticated();
        $this->get('/')->assertOk();
        $this->assertDatabaseHas('social_accounts', ['provider' => $this->provider, 'provider_user_id' => '1234']);
    }

    protected function assertLoginRejected(): void
    {
        $this->get("/login/callback/$this->provider")->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
