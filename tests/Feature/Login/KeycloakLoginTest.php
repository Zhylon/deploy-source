<?php

namespace Tests\Feature\Login;

class KeycloakLoginTest extends OidcLoginTest
{
    protected string $provider = 'keycloak';

    protected string $issuer = 'https://id.example.com/realms/zhylon';

    protected function configureService(): void
    {
        config(['services.keycloak' => ['client_id' => 'client', 'client_secret' => 'secret', 'redirect' => '/callback', 'issuer' => $this->issuer]]);
    }
}
