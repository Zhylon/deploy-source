<?php

namespace App\Webhooks;

use App\Webhooks\Contracts\WebhookProvider;
use App\Webhooks\Providers\AzureDevOps;
use App\Webhooks\Providers\Bitbucket;
use App\Webhooks\Providers\BitbucketServer;
use App\Webhooks\Providers\Forgejo;
use App\Webhooks\Providers\Generic;
use App\Webhooks\Providers\Gitea;
use App\Webhooks\Providers\GitHub;
use App\Webhooks\Providers\GitLab;
use App\Webhooks\Providers\Gogs;
use App\Webhooks\Providers\SourceHut;
use Illuminate\Support\Manager;
use InvalidArgumentException;

/**
 * @method WebhookProvider driver(string|null $driver = null)
 */
class WebhookManager extends Manager
{
    /**
     * The providers a webhook can be created for.
     *
     * @return array<string, string>
     */
    public function providers(): array
    {
        return config('webhooks.providers');
    }

    protected function createBitbucketDriver(): Bitbucket
    {
        return new Bitbucket;
    }

    protected function createGithubDriver(): GitHub
    {
        return new GitHub;
    }

    protected function createGitlabDriver(): GitLab
    {
        return new GitLab;
    }

    protected function createGiteaDriver(): Gitea
    {
        return new Gitea;
    }

    protected function createGogsDriver(): Gogs
    {
        return new Gogs;
    }

    protected function createBitbucketServerDriver(): BitbucketServer
    {
        return new BitbucketServer;
    }

    protected function createAzureDevopsDriver(): AzureDevOps
    {
        return new AzureDevOps;
    }

    protected function createForgejoDriver(): Forgejo
    {
        return new Forgejo;
    }

    protected function createGenericDriver(): Generic
    {
        return new Generic;
    }

    protected function createSourcehutDriver(): SourceHut
    {
        return new SourceHut;
    }

    public function getDefaultDriver()
    {
        throw new InvalidArgumentException('No webhook provider was specified.');
    }
}
