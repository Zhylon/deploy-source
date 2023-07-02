<?php

namespace Tests\Feature\Login;

class AuthentikLoginTest extends OidcLoginTest
{
    protected string $provider = 'authentik';

    protected string $issuer = 'https://id.example.com/application/o/deploy-source';

    protected function configureService(): void
    {
        config(['services.authentik' => ['client_id' => 'client', 'client_secret' => 'secret', 'redirect' => '/callback', 'issuer' => $this->issuer]]);
    }

    /**
     * The issuer of authentik ends with a slash.
     */
    protected function fakeIdentityProvider(array $userInfo = [], array $idToken = [], ?string $issuer = null): void
    {
        parent::fakeIdentityProvider($userInfo, $idToken + ['iss' => $this->issuer.'/'], $issuer ?? $this->issuer.'/');
    }
}
