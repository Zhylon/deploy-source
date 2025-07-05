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
        'generic' => 'Generic',
        'sourcehut' => 'SourceHut',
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

    /*
    |--------------------------------------------------------------------------
    | Generic Webhooks
    |--------------------------------------------------------------------------
    |
    | For services without an own driver that sign the raw body with a shared
    | secret. The paths use dot notation to find the values in the JSON body.
    | Supported algorithms: "sha1", "sha256", "sha512"
    |
    */

    'generic' => [
        'header' => env('WEBHOOK_GENERIC_HEADER', 'X-Signature'),
        'algorithm' => env('WEBHOOK_GENERIC_ALGORITHM', 'sha256'),
        'prefix' => env('WEBHOOK_GENERIC_PREFIX', ''),
        'repository' => env('WEBHOOK_GENERIC_REPOSITORY_PATH', 'repository.full_name'),
        'branch' => env('WEBHOOK_GENERIC_BRANCH_PATH', 'ref'),
        'commit' => env('WEBHOOK_GENERIC_COMMIT_PATH', 'after'),
    ],

    /*
    |--------------------------------------------------------------------------
    | SourceHut
    |--------------------------------------------------------------------------
    |
    | The public Ed25519 key that git.sr.ht uses to sign all webhooks. Change it
    | if you use your own instance.
    |
    */

    'sourcehut' => [
        'public_key' => env('WEBHOOK_SOURCEHUT_PUBLIC_KEY', 'uX7KWyyDNMaBma4aVbJ/cbUQpdjqczuCyK/HxzV/u+4='),
    ],

];
