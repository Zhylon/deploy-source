<?php

namespace App\Login;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\ProviderInterface;
use Laravel\Socialite\Two\User;
use RuntimeException;

/**
 * Socialite driver for every identity provider that supports OpenID Connect Discovery.
 */
class OidcProvider extends AbstractProvider implements ProviderInterface
{
    protected $scopes = ['openid', 'profile', 'email'];

    protected $scopeSeparator = ' ';

    protected $usesPKCE = true;

    private string $issuer = '';

    /** @var array<string, mixed> */
    private array $claims = [];

    public function setIssuer(string $issuer): static
    {
        $this->issuer = rtrim($issuer, '/');

        return $this;
    }

    protected function getAuthUrl($state): string
    {
        return $this->buildAuthUrlFromBase($this->endpoint('authorization_endpoint'), $state);
    }

    protected function getTokenUrl(): string
    {
        return $this->endpoint('token_endpoint');
    }

    /**
     * @param  string  $code
     * @return array<string, mixed>
     */
    public function getAccessTokenResponse($code): array
    {
        $response = Http::asForm()->acceptJson()->timeout(10)->post($this->getTokenUrl(), $this->getTokenFields($code))->throw()->json();
        $this->claims = $this->validate((string) ($response['id_token'] ?? ''));

        return $response;
    }

    /**
     * @param  string  $token
     * @return array<string, mixed>
     */
    protected function getUserByToken($token): array
    {
        $info = Http::acceptJson()->withToken($token)->timeout(10)->get($this->endpoint('userinfo_endpoint'))->throw()->json();

        if (! isset($info['sub'], $this->claims['sub']) || $info['sub'] !== $this->claims['sub']) {
            throw new RuntimeException('The user info does not belong to the ID token.');
        }

        // Some providers only add groups and roles to one of both.
        return $info + $this->claims;
    }

    /**
     * @param  array<string, mixed>  $user
     */
    protected function mapUserToObject(array $user): User
    {
        return (new User)->setRaw($user)->map([
            'id' => $user['sub'],
            'nickname' => $user['preferred_username'] ?? null,
            'name' => $user['name'] ?? null,
            'email' => $user['email'] ?? null,
        ]);
    }

    /**
     * The token was received directly from the token endpoint over TLS, therefore the signature
     * does not have to be verified (OpenID Connect Core 1.0, section 3.1.3.7).
     *
     * @return array<string, mixed>
     */
    private function validate(string $token): array
    {
        $payload = explode('.', $token)[1] ?? '';
        $claims = json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true) ?: [];

        $valid = ($claims['iss'] ?? null) === $this->configuration()['issuer']
            && in_array($this->clientId, (array) ($claims['aud'] ?? []), true)
            && ($claims['exp'] ?? 0) > now()->getTimestamp() - 60;

        return $valid ? $claims : throw new RuntimeException('The ID token is invalid.');
    }

    private function endpoint(string $name): string
    {
        return $this->configuration()[$name] ?? throw new RuntimeException("The identity provider has no $name.");
    }

    /**
     * @return array<string, mixed>
     */
    private function configuration(): array
    {
        if ($this->issuer === '') {
            throw new RuntimeException('The issuer of the identity provider is not configured.');
        }

        return Cache::remember('oidc.'.sha1($this->issuer), 3600, function () {
            $configuration = Http::acceptJson()->timeout(10)->get($this->issuer.'/.well-known/openid-configuration')->throw()->json();

            if (rtrim($configuration['issuer'] ?? '', '/') !== $this->issuer) {
                throw new RuntimeException('The issuer does not match the configured URL.');
            }

            return $configuration;
        });
    }
}
