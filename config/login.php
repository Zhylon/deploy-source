<?php

use App\Login\Providers\BitbucketLogin;
use App\Login\Providers\GiteaLogin;
use App\Login\Providers\GitHubLogin;
use App\Login\Providers\GitLabLogin;
use App\Login\Providers\GoogleLogin;
use App\Login\Providers\MicrosoftLogin;
use App\Login\Providers\OidcLogin;
use App\Login\Providers\SlackLogin;

return [

    /*
    |--------------------------------------------------------------------------
    | Approval
    |--------------------------------------------------------------------------
    |
    | If enabled, new users are pending after their first login until they are
    | approved by an admin or with "php artisan user:approve".
    |
    */

    'require_approval' => env('AUTH_REQUIRE_APPROVAL', false),

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    |
    | The role of new users: "admin", "developer" or "reader". The mapping can
    | assign another role to the members of a group, organization or team of a
    | provider, e.g. "github:zhylon/ops=admin,github:zhylon=developer".
    |
    */

    'default_role' => env('AUTH_DEFAULT_ROLE', 'reader'),

    'role_mapping' => env('AUTH_ROLE_MAPPING'),

    /*
    |--------------------------------------------------------------------------
    | Session Lifetime
    |--------------------------------------------------------------------------
    |
    | Users have to sign in again after the maximum lifetime (in minutes), even
    | if they are active, 0 disables the limit. Critical actions require that
    | the last login is not older than the confirmation timeout (in minutes).
    |
    */

    'session_max_lifetime' => env('AUTH_SESSION_MAX_LIFETIME', 720),

    'confirmation_timeout' => env('AUTH_CONFIRMATION_TIMEOUT', 15),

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
            'class' => BitbucketLogin::class,
            'label' => 'Bitbucket',
            'icon' => 'bucket',
            'enabled' => env('AUTH_BITBUCKET_ENABLED', true),
            'allowed_domains' => env('AUTH_BITBUCKET_ALLOWED_DOMAINS', env('DEPLOY_ALLOWED_USERS')),
            'allowed_users' => env('AUTH_BITBUCKET_ALLOWED_USERS'),
        ],

        'github' => [
            'class' => GitHubLogin::class,
            'label' => 'GitHub',
            'icon' => 'github',
            'enabled' => env('AUTH_GITHUB_ENABLED', false),
            'allowed_domains' => env('AUTH_GITHUB_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_GITHUB_ALLOWED_USERS'),
            'allowed_organizations' => env('AUTH_GITHUB_ALLOWED_ORGANIZATIONS'),
            'allowed_teams' => env('AUTH_GITHUB_ALLOWED_TEAMS'),
        ],

        'gitlab' => [
            'class' => GitLabLogin::class,
            'label' => 'GitLab',
            'icon' => 'gitlab',
            'enabled' => env('AUTH_GITLAB_ENABLED', false),
            'allowed_domains' => env('AUTH_GITLAB_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_GITLAB_ALLOWED_USERS'),
            'allowed_groups' => env('AUTH_GITLAB_ALLOWED_GROUPS'),
        ],

        'microsoft' => [
            'class' => MicrosoftLogin::class,
            'label' => 'Microsoft',
            'icon' => 'microsoft',
            'enabled' => env('AUTH_MICROSOFT_ENABLED', false),
            'allowed_domains' => env('AUTH_MICROSOFT_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_MICROSOFT_ALLOWED_USERS'),
            'allowed_groups' => env('AUTH_MICROSOFT_ALLOWED_GROUPS'),
        ],

        'google' => [
            'class' => GoogleLogin::class,
            'label' => 'Google',
            'icon' => 'google',
            'enabled' => env('AUTH_GOOGLE_ENABLED', false),
            'allowed_domains' => env('AUTH_GOOGLE_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_GOOGLE_ALLOWED_USERS'),
        ],

        'gitea' => [
            'class' => GiteaLogin::class,
            'label' => env('AUTH_GITEA_LABEL', 'Gitea'),
            'icon' => 'git',
            'enabled' => env('AUTH_GITEA_ENABLED', false),
            'allowed_domains' => env('AUTH_GITEA_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_GITEA_ALLOWED_USERS'),
            'allowed_organizations' => env('AUTH_GITEA_ALLOWED_ORGANIZATIONS'),
        ],

        'oidc' => [
            'class' => OidcLogin::class,
            'label' => env('AUTH_OIDC_LABEL', 'Single Sign-On'),
            'icon' => 'shield-lock',
            'enabled' => env('AUTH_OIDC_ENABLED', false),
            'allowed_domains' => env('AUTH_OIDC_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_OIDC_ALLOWED_USERS'),
            'allowed_groups' => env('AUTH_OIDC_ALLOWED_GROUPS'),
            'groups_claim' => env('AUTH_OIDC_GROUPS_CLAIM', 'groups'),
            'scopes' => env('AUTH_OIDC_SCOPES'),
        ],

        'keycloak' => [
            'class' => OidcLogin::class,
            'label' => 'Keycloak',
            'icon' => 'shield-lock',
            'enabled' => env('AUTH_KEYCLOAK_ENABLED', false),
            'allowed_domains' => env('AUTH_KEYCLOAK_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_KEYCLOAK_ALLOWED_USERS'),
            'allowed_groups' => env('AUTH_KEYCLOAK_ALLOWED_GROUPS'),
            'groups_claim' => env('AUTH_KEYCLOAK_GROUPS_CLAIM', 'groups'),
            'scopes' => env('AUTH_KEYCLOAK_SCOPES'),
        ],

        'authentik' => [
            'class' => OidcLogin::class,
            'label' => 'authentik',
            'icon' => 'shield-lock',
            'enabled' => env('AUTH_AUTHENTIK_ENABLED', false),
            'allowed_domains' => env('AUTH_AUTHENTIK_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_AUTHENTIK_ALLOWED_USERS'),
            'allowed_groups' => env('AUTH_AUTHENTIK_ALLOWED_GROUPS'),
            'groups_claim' => 'groups',
            'scopes' => null,
        ],

        'slack' => [
            'class' => SlackLogin::class,
            'label' => 'Slack',
            'icon' => 'slack',
            'enabled' => env('AUTH_SLACK_ENABLED', false),
            'allowed_domains' => env('AUTH_SLACK_ALLOWED_DOMAINS'),
            'allowed_users' => env('AUTH_SLACK_ALLOWED_USERS'),
            'allowed_teams' => env('AUTH_SLACK_ALLOWED_TEAMS'),
        ],

    ],

];
