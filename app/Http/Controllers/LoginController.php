<?php

namespace App\Http\Controllers;

use App\Login\UserResolver;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;

/**
 * @author Tobias Maxham <git@maxham.de>
 */
class LoginController
{
    public function login(): View
    {
        return view('login');
    }

    public function redirectToProvider(): Response
    {
        return Socialite::driver('bitbucket')->redirect();
    }

    public function callback(UserResolver $users): RedirectResponse
    {
        $identity = Socialite::driver('bitbucket')->user();
        if (! $identity->getId() || ! $identity->getEmail()) {
            throw new Exception('Invalid user data.');
        }

        Auth::login($users->resolve('bitbucket', $identity));
        session()->regenerate();

        return redirect()->intended(route('index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
