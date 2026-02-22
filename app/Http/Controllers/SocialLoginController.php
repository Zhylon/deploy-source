<?php

namespace App\Http\Controllers;

use App\Events\LoginRejected;
use App\Events\LoginSucceeded;
use App\Login\LoginProvider;
use App\Login\LoginProviders;
use App\Login\LoginSession;
use App\Login\UserResolver;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class SocialLoginController
{
    public function __construct(private LoginProviders $providers) {}

    /**
     * The login page is part of the admin panel, the previous URL is still used by bookmarks.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->session()->reflash();

        return redirect()->to(Filament::getLoginUrl());
    }

    public function redirect(Request $request, string $provider): Response
    {
        $provider = $this->provider($provider);

        try {
            return $provider->redirect($request->boolean('confirm'));
        } catch (Throwable $exception) {
            // The configuration of the identity provider could not be discovered.
            report($exception);

            return $this->failed(__('The login failed. Please try again.'));
        }
    }

    /**
     * The default provider keeps the callback URL of previous versions alive.
     */
    public function callback(Request $request, UserResolver $users, string $provider = 'bitbucket'): RedirectResponse
    {
        $provider = $this->provider($provider);

        try {
            $identity = $provider->user();
            $user = $provider->allows($identity) ? $users->resolve($provider, $identity) : null;
        } catch (Throwable $exception) {
            // The user cancelled the login, the state expired or the provider is not reachable.
            report($exception);

            return $this->failed(__('The login failed. Please try again.'));
        }

        $context = ['provider' => $provider->name(), 'id' => $identity->getId(), 'email' => $identity->getEmail(), 'ip' => $request->ip()];
        if (! $user || $user->deactivated_at) {
            Log::channel('logins')->warning('Login rejected', $context);
            LoginRejected::dispatch($provider->name(), $identity->getEmail(), $request->ip());

            return $this->failed(__('You are not allowed to sign in.'));
        }

        Auth::login($user);
        $request->session()->regenerate();
        LoginSession::start($request, $provider->name());
        Log::channel('logins')->info('Login succeeded', $context);
        LoginSucceeded::dispatch($user, $provider->name(), $request->ip());

        return redirect()->intended(Filament::getUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(Filament::getLoginUrl());
    }

    private function provider(string $name): LoginProvider
    {
        return $this->providers->find($name) ?? abort(404);
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->to(Filament::getLoginUrl())->withErrors(['login' => $message]);
    }
}
