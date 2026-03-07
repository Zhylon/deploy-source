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
            'commits' => $this->formatCommits(),
            'targets' => TargetStatus::all(),
            'currentPage' => Deployer::currentPage(),
        ]);
    }

    public function commits(): JsonResponse
    {
        return response()->json(['data' => $this->formatCommits()]);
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
