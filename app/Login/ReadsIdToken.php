<?php

namespace App\Login;

use Laravel\Socialite\Two\User as SocialiteUser;
use SocialiteProviders\Manager\OAuth2\User as ManagerUser;

trait ReadsIdToken
{
    /**
     * The claims of the ID token.
     *
     * The token was received directly from the token endpoint over TLS, therefore the
     * signature does not have to be verified (OpenID Connect Core 1.0, section 3.1.3.7).
     *
     * @return array<string, mixed>
     */
    protected function idTokenClaims(SocialiteUser $user): array
    {
        $token = $user instanceof ManagerUser ? ($user->accessTokenResponseBody['id_token'] ?? '') : '';
        $payload = explode('.', (string) $token)[1] ?? '';

        return json_decode((string) base64_decode(strtr($payload, '-_', '+/')), true) ?: [];
    }
}
