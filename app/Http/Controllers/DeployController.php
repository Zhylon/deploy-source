<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeployRequest;
use App\Login\LoginSession;
use App\Support\Deployer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class DeployController
{
    public function index(): View
    {
        $currentPage = Deployer::currentPage();
        $commits = Deployer::getCommits();
        $prodCommit = Deployer::getRemoteVersion();
        $sources = Deployer::getSources();

        return view('deploy', compact('commits', 'currentPage', 'sources', 'prodCommit'));
    }

    public function deploy(DeployRequest $request): RedirectResponse
    {
        $environment = $request->get('environment');
        if (Deployer::isCritical($environment) && ! LoginSession::isConfirmed($request)) {
            redirect()->setIntendedUrl(route('index', ['environment' => $environment]));

            return redirect()->route('login.confirm');
        }

        $bool = Deployer::deploy($environment);
        if ($bool) {
            return redirect()->route('index')->withInput()->with('success', __('Deploy Job executed'));
        }

        return redirect()->route('index')->withErrors([
            'deploy' => __('Deploy Job failed'),
        ]);
    }

    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'icons' => [
                [
                    'src' => 'images/icon-192x192.png',
                    'sizes' => '192x192',
                ],
            ],
            'start_url' => './?homescreen=1',
            'display' => 'standalone',
        ]);
    }
}
