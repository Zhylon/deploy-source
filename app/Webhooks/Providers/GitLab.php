<?php

namespace App\Webhooks\Providers;

use App\Models\Webhook;
use App\Webhooks\Contracts\WebhookProvider;
use Illuminate\Http\Request;

/**
 * GitLab does not sign the request, it sends the secret token in a header.
 *
 * @see https://docs.gitlab.com/ee/user/project/integrations/webhooks.html
 */
class GitLab implements WebhookProvider
{
    use MapsRefPushes;

    public function verify(Request $request, Webhook $webhook): bool
    {
        $token = (string) $request->header('X-Gitlab-Token');

        return $webhook->secret !== '' && hash_equals($webhook->secret, $token);
    }

    public function event(Request $request): string
    {
        return (string) $request->header('X-Gitlab-Event');
    }

    /**
     * The "Test" button of GitLab sends a regular event.
     */
    public function isPing(Request $request): bool
    {
        return false;
    }

    protected function pushEvent(): string
    {
        return 'Push Hook';
    }

    protected function repositoryKey(): string
    {
        return 'project.path_with_namespace';
    }
}
