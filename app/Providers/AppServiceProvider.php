<?php

namespace App\Providers;

use App\Login\OidcProvider;
use App\Webhooks\WebhookManager;
use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\Facades\Socialite;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WebhookManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Socialite does not support OpenID Connect Discovery out of the box.
        foreach (['oidc', 'keycloak', 'authentik'] as $name) {
            Socialite::extend($name, function () use ($name) {
                $config = config("services.$name");

                /** @var OidcProvider $provider */
                $provider = Socialite::buildProvider(OidcProvider::class, $config);

                return $provider->setIssuer((string) $config['issuer']);
            });
        }
    }
}
