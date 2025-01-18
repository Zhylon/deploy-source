<?php

namespace Tests\Feature\Login;

use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use SocialiteProviders\Manager\OAuth2\User as ManagerUser;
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
     * @param  array<string, mixed>  $raw  The user info of the provider
     * @param  array<string, mixed>  $claims  The claims of the ID token
     */
    protected function fakeIdentity(string $email = 'jane@example.com', array $raw = [], array $claims = []): SocialiteUser
    {
        $user = (new ManagerUser)
            ->setRaw($raw)
            ->map(['id' => '1234', 'nickname' => 'jane', 'name' => 'Jane Doe', 'email' => $email])
            ->setToken('token');
        $user->setAccessTokenResponseBody(['id_token' => 'e30.'.rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=').'.signature']);

        Socialite::shouldReceive('driver')->with($this->provider)->andReturn(Mockery::mock(Provider::class, ['user' => $user]));

        return $user;
    }

    protected function assertLoginAccepted(): void
    {
        $this->get("/login/callback/$this->provider")->assertRedirect(route('index'));
        $this->assertAuthenticated();
        $this->get('/')->assertOk();
        $this->assertDatabaseHas('activity_logs', ['type' => 'login']);
        $this->assertDatabaseHas('social_accounts', ['provider' => $this->provider, 'provider_user_id' => '1234']);
    }

    protected function assertLoginRejected(): void
    {
        $this->get("/login/callback/$this->provider")->assertRedirect(route('login'))->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
