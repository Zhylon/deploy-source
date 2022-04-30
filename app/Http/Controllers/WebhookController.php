<?php

namespace App\Http\Controllers;

use App\Support\Deployer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * @author Tobias Maxham <git@zhylon.net>
 */
class WebhookController
{
    public function bitbucket(Request $request): Response
    {
        $expected = (string) config('deployment.webhook_secret');
        $given = $request->input('secret');

        if ('' === $expected || ! is_string($given) || ! hash_equals($expected, $given)) {
            return response()->json(['error' => 'Invalid secret'], 403);
        }

        $changes = $request->input('push.changes');
        collect(is_array($changes) ? $changes : [])
            ->map(fn ($change) => data_get($change, 'new.name'))
            ->filter(fn ($branch) => is_string($branch) && '' !== $branch)
            ->unique()
            ->each(fn (string $branch) => Deployer::deployBranch($branch));

        return response('');
    }
}
