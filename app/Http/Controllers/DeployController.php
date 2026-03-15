<?php

namespace App\Http\Controllers;

use App\Support\Deployer;
use App\Support\TargetStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class DeployController
{
    public function index(): View
    {
        return view('deploy', [
            'activities' => ActivityController::latest(),
            'commits' => Deployer::getCommits(Deployer::currentPage()),
            'targets' => TargetStatus::all(),
            'currentPage' => Deployer::currentPage(),
        ]);
    }

    public function commits(): JsonResponse
    {
        return response()->json(['data' => Deployer::getCommits(Deployer::currentPage())]);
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
