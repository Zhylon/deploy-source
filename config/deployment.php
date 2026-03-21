<?php

return [
    'landing_page' => env('LANDING_PAGE_ENABLED', true),
    'panel_path' => env('FILAMENT_PATH', 'admin'),
    'app_logo' => env('DEPLOY_LOGO') ?: 'images/logo.svg',
    'remote_version_url' => env('DEPLOY_REMOTE_VERSION_URL'),
    'cache' => [ // in seconds
        'remote_version' => env('DEPLOY_CACHE_REMOTE_VERSION', 100),
        'commits' => env('DEPLOY_CACHE_COMMITS', 30),
    ],
    'logging_channel' => env('DEPLOY_LOGGING_CHANNEL', 'scripts'),
    'repository' => [
        'auth_username' => env('DEPLOY_BITBUCKET_AUTH_USERNAME'),
        'auth_password' => env('DEPLOY_BITBUCKET_AUTH_PASSWORD'),
        'username' => env('DEPLOY_BITBUCKET_USERNAME'),
        'reponame' => env('DEPLOY_BITBUCKET_REPONAME'),
        'base_branch' => env('DEPLOY_BITBUCKET_BASEBRANCH'),
        'pagelen' => env('DEPLOY_BITBUCKET_PAGELEN', 6),
    ],
    'script_timeout' => env('DEPLOY_SCRIPT_TIMEOUT', 300), // in seconds
    'refresh_page' => env('DEPLOY_REFRESH_PAGE', 600), // in seconds
    'refresh_activity' => env('DEPLOY_REFRESH_ACTIVITY', 10), // in seconds
    'activity_log_retention_days' => env('ACTIVITY_LOG_RETENTION_DAYS', 365), // 0 keeps the entries forever
    'import' => [ // only used by "php artisan scripts:import-env" for the upgrade from version 7
        'sources' => env('DEPLOY_SOURCES'),
        'scripts' => env('DEPLOY_SCRIPTS'),
        'descriptions' => env('DEPLOY_DESCRIPTIONS'),
        'critical_actions' => env('DEPLOY_CRITICAL_ACTIONS'),
        'limitation' => env('DEPLOY_LIMITATION', 'mon,tue,wed,thu,fri,sat,sun'),
    ],
];
