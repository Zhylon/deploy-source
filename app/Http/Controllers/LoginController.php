<?php

namespace App\Http\Controllers;

use App\Models\User;
use Exception;
use Illuminate\Http\RedirectResponse;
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

    public function callback(): RedirectResponse
    {
        $data = Socialite::driver('bitbucket')->user();
        if (null == $data || ! isset($data->token)) {
            throw new Exception('Invalid Auth Token.');
        }

        $user = new User();
        $user->name = $data->getName();
        $user->email = $data->getEmail();

        session()->regenerate();
        session(['user' => $user]);

        return redirect()->route('index');
    }
}
