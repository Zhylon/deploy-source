<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Webhook Providers
    |--------------------------------------------------------------------------
    |
    | All providers a webhook can be created for. The key is the name of the
    | driver and part of the webhook URL, the value is the displayed name.
    |
    */

    'providers' => [
        'bitbucket' => 'Bitbucket Cloud',
        'github' => 'GitHub',
        'gitlab' => 'GitLab',
        'gitea' => 'Gitea',
        'gogs' => 'Gogs',
        'bitbucket-server' => 'Bitbucket Data Center',
        'azure-devops' => 'Azure DevOps',
        'forgejo' => 'Forgejo',
    ],

    /*
    |--------------------------------------------------------------------------
    | GitHub
    |--------------------------------------------------------------------------
    |
    | Old GitHub Enterprise servers only send the weak SHA-1 signature. Only
    | allow it if your server does not support "X-Hub-Signature-256".
    |
    */

    'github' => [
        'allow_sha1' => env('WEBHOOK_GITHUB_ALLOW_SHA1', false),
    ],

];
