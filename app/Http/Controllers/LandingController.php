<?php

namespace App\Http\Controllers;

use App\Support\Deployer;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The public part of the application. It must not reveal anything about scripts, commits or users.
 *
 * @author Tobias Maxham <git@zhylon.net>
 */
class LandingController
{
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to((string) Filament::getUrl());
        }

        return config('deployment.landing_page') ? view('landing') : redirect()->to((string) Filament::getLoginUrl());
    }

    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'icons' => [
                [
                    'src' => Deployer::logo(),
                    'sizes' => 'any',
                ],
            ],
            'start_url' => './?homescreen=1',
            'display' => 'standalone',
        ]);
    }
}
