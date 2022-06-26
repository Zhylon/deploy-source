<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Approval
    |--------------------------------------------------------------------------
    |
    | If enabled, new users are pending after their first login until they are
    | approved with "php artisan user:approve".
    |
    */

    'require_approval' => env('AUTH_REQUIRE_APPROVAL', false),

    /*
    |--------------------------------------------------------------------------
    | Login Providers
    |--------------------------------------------------------------------------
    |
    | The credentials are located in config/services.php. A provider without
    | any restriction (domains, users, ...) rejects everybody. Lists may be
    | separated by commas or semicolons.
    |
    */

    'providers' => [

        'bitbucket' => [
            'class' => App\Login\Providers\BitbucketLogin::class,
            'label' => 'Bitbucket',
            'enabled' => env('AUTH_BITBUCKET_ENABLED', true),
            'allowed_domains' => env('AUTH_BITBUCKET_ALLOWED_DOMAINS', env('DEPLOY_ALLOWED_USERS')),
            'allowed_users' => env('AUTH_BITBUCKET_ALLOWED_USERS'),
        ],

    ],

];
