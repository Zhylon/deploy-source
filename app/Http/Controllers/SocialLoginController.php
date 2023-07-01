<?php

namespace App\Http\Controllers;

use App\Login\LoginProvider;
use App\Login\LoginProviders;
use App\Login\UserResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class SocialLoginController
{
    public function __construct(private LoginProviders $providers)
    {
    }

    public function login(): View
    {
        return view('login', ['providers' => $this->providers->enabled()]);
    }

    public function redirect(string $provider): Response
    {
        $provider = $this->provider($provider);

        try {
            return $provider->redirect();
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
            $allowed = $provider->allows($identity);
        } catch (Throwable $exception) {
            // The user cancelled the login, the state expired or the provider is not reachable.
            report($exception);

            return $this->failed(__('The login failed. Please try again.'));
        }

        $context = ['provider' => $provider->name(), 'id' => $identity->getId(), 'email' => $identity->getEmail(), 'ip' => $request->ip()];
        if (! $allowed) {
            Log::channel('logins')->warning('Login rejected', $context);

            return $this->failed(__('You are not allowed to sign in.'));
        }

        Auth::login($users->resolve($provider->name(), $identity));
        $request->session()->regenerate();
        Log::channel('logins')->info('Login succeeded', $context);

        return redirect()->intended(route('index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function provider(string $name): LoginProvider
    {
        return $this->providers->find($name) ?? abort(404);
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['login' => $message]);
    }
}
