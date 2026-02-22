<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeployRequest;
use App\Login\LoginSession;
use App\Models\Execution;
use App\Support\Deployer;
use App\Support\TargetStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class DeployController
{
    public function index(Request $request): View
    {
        return view('deploy', [
            'activities' => ActivityController::latest(),
            'actions' => $request->user()->can('create', Execution::class) ? Deployer::getActions() : [],
            'canDeploy' => Deployer::canDeploy(),
            'commits' => $this->formatCommits(),
            'targets' => TargetStatus::all(),
            'currentPage' => Deployer::currentPage(),
        ]);
    }

    public function commits(): JsonResponse
    {
        return response()->json(['data' => $this->formatCommits()]);
    }

    public function deploy(DeployRequest $request): RedirectResponse
    {
        $environment = $request->get('environment');
        if (Deployer::isCritical($environment) && ! LoginSession::isConfirmed($request)) {
            redirect()->setIntendedUrl(route('index', ['environment' => $environment]));

            return redirect()->route('filament.admin.auth.confirm');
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
                    'src' => Deployer::logo(),
                    'sizes' => 'any',
                ],
            ],
            'start_url' => './?homescreen=1',
            'display' => 'standalone',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function formatCommits(): array
    {
        $deployed = Deployer::getRemoteVersion();

        return Deployer::getCommits()->map(fn ($commit) => [
            'sha' => $commit->hash,
            'message' => trim($commit->message),
            'author' => $commit->author->user->display_name ?? $commit->author->raw,
            'date' => $commit->date,
            'url' => $commit->links->html->href,
            'merge' => count($commit->parents) > 1,
            'deployed' => $deployed !== '' && str_starts_with($commit->hash, $deployed),
        ])->values()->all();
    }
}
