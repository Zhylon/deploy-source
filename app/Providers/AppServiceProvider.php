<?php

namespace App\Providers;

use App\Login\OidcProvider;
use App\Webhooks\WebhookManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\Facades\Socialite;
use SocialiteProviders\Gitea\GiteaExtendSocialite;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\MicrosoftExtendSocialite;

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
        Event::listen(SocialiteWasCalled::class, [GiteaExtendSocialite::class, 'handle']);
        Event::listen(SocialiteWasCalled::class, [MicrosoftExtendSocialite::class, 'handle']);

        Paginator::useBootstrapFive();

        // The templates of Filament contain inline scripts and styles. Only tags that are written in
        // a template get the nonce, everything that is added to the page at runtime stays blocked.
        Blade::prepareStringsForCompilationUsing(
            fn (string $template): string => (string) preg_replace('/<(script|style)(?![^>]*\snonce=)(?=[\s>])/', '<$1 nonce="{{ \\Illuminate\\Support\\Facades\\Vite::cspNonce() }}"', $template)
        );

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
