<?php

namespace Tests\Feature\Login;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;

/**
 * Runs the complete authorization code flow against a faked identity provider.
 */
class OidcLoginTest extends LoginTestCase
{
    protected string $provider = 'oidc';

    protected string $issuer = 'https://id.example.com';

    protected array $claims = ['sub' => '1234', 'name' => 'Jane Doe', 'email' => 'jane@example.com', 'email_verified' => true];

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureService();
        $this->configure(['allowed_domains' => 'example.com', 'allowed_groups' => null]);
        $this->fakeIdentityProvider();
    }

    protected function configureService(): void
    {
        config(['services.oidc' => ['client_id' => 'client', 'client_secret' => 'secret', 'redirect' => '/callback', 'issuer' => $this->issuer]]);
    }

    protected function fakeIdentityProvider(array $userInfo = [], array $idToken = [], ?string $issuer = null): void
    {
        $claims = $idToken + ['iss' => $this->issuer, 'aud' => 'client', 'exp' => now()->addMinutes(5)->getTimestamp(), 'sub' => '1234'];
        $jwt = 'e30.'.rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=').'.signature';

        $this->fakeHttp([
            $this->issuer.'/.well-known/openid-configuration' => Http::response([
                'issuer' => $issuer ?? $this->issuer,
                'authorization_endpoint' => 'https://id.example.com/authorize',
                'token_endpoint' => 'https://id.example.com/token',
                'userinfo_endpoint' => 'https://id.example.com/userinfo',
            ]),
            'id.example.com/token' => Http::response(['access_token' => 'access', 'id_token' => $jwt, 'expires_in' => 300]),
            'id.example.com/userinfo' => Http::response($userInfo + $this->claims),
        ]);
    }

    private function login(): TestResponse
    {
        Socialite::forgetDrivers();
        parse_str(parse_url($this->get("/login/redirect/$this->provider")->headers->get('Location'), PHP_URL_QUERY), $query);

        // The drivers keep the request they were created with.
        Socialite::forgetDrivers();

        return $this->get("/login/callback/$this->provider?code=code&state=".$query['state']);
    }

    private function assertAccepted(): void
    {
        $this->login()->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('social_accounts', ['provider' => $this->provider, 'provider_user_id' => '1234']);
    }

    private function assertRejected(): void
    {
        $this->login()->assertRedirect('/admin/login')->assertSessionHasErrors('login');
        $this->assertGuest();
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://id.example.com/token');
    }

    public function test_the_user_is_redirected_to_the_discovered_endpoint(): void
    {
        $location = $this->get("/login/redirect/$this->provider")->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://id.example.com/authorize?client_id=client', $location);
        $this->assertStringContainsString('scope=openid+profile+email', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertStringNotContainsString('prompt=', $location);
        $this->assertStringContainsString('prompt=login', $this->get("/login/redirect/$this->provider?confirm=1")->headers->get('Location'));
    }

    public function test_allowed_users_can_sign_in(): void
    {
        $this->assertAccepted();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://id.example.com/token'
            && $request['code'] === 'code' && $request['code_verifier'] !== '');
    }

    public function test_unverified_addresses_and_other_domains_are_rejected(): void
    {
        $this->fakeIdentityProvider(['email_verified' => false]);
        $this->assertRejected();

        $this->fakeIdentityProvider(['email' => 'jane@other.test']);
        $this->assertRejected();
    }

    public function test_invalid_id_tokens_are_rejected(): void
    {
        foreach ([['iss' => 'https://evil.test'], ['aud' => 'other'], ['exp' => 1], ['sub' => '5678']] as $claims) {
            $this->fakeIdentityProvider(idToken: $claims);
            $this->assertRejected();
        }
    }

    public function test_the_issuer_has_to_match(): void
    {
        $this->fakeIdentityProvider(issuer: 'https://evil.test');

        $this->get("/login/callback/$this->provider?code=code")->assertRedirect('/admin/login');
        $this->get("/login/redirect/$this->provider")->assertRedirect('/admin/login')->assertSessionHasErrors('login');
    }

    public function test_the_login_can_be_restricted_to_groups(): void
    {
        $this->configure(['allowed_domains' => null, 'allowed_groups' => 'deployers']);

        $this->fakeIdentityProvider(['groups' => ['readers']]);
        $this->assertRejected();

        $this->fakeIdentityProvider(['groups' => ['/Deployers']]);
        $this->assertAccepted();
    }

    public function test_the_groups_claim_can_be_nested(): void
    {
        $this->configure(['allowed_domains' => null, 'allowed_groups' => 'deployers', 'groups_claim' => 'realm_access.roles']);
        $this->fakeIdentityProvider(idToken: ['realm_access' => ['roles' => ['deployers']]]);

        $this->assertAccepted();
    }

    public function test_the_provider_can_be_disabled(): void
    {
        $this->configure(['enabled' => false]);

        $this->get("/login/redirect/$this->provider")->assertNotFound();
    }
}
