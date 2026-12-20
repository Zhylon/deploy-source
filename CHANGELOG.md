# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [10.0.0] - 2026-12-20

### Changed

- Modernize the code with Rector and Pint
- Require PHP 8.6
- Build the assets with Node.js 24 or newer
- Update dependencies

### Removed

- Support for PHP 8.3, 8.4 and 8.5, only the latest PHP and Laravel versions are supported from now on

## [9.1.1] - 2026-09-19

### Changed

- Update dependencies

## [9.1.0] - 2026-07-04

### Added

- Verify the signature of GitLab webhooks with a signing token (GitLab 19.0 and newer)

## [9.0.0] - 2026-04-19

### Changed

- Upgrade to Laravel 13
- Adopt the configuration of Laravel 13, all users have to sign in again
- Build the assets with Vite 8, Node.js 20.19, 22.12 or newer is required

### Security

- Sessions and the cache no longer restore PHP objects

## [8.0.0] - 2026-03-21

### Added

- Admin panel with Filament 5 (`FILAMENT_PATH`)
- Scripts are managed in the admin panel: roles, weekdays, confirmation and order
- Changes of scripts are recorded in the activity log
- Import the scripts of the environment file with `php artisan scripts:import-env`
- Page "Deploy" in the admin panel, scripts are executed by the queue
- Scripts can create a flag file for another process
- Webhooks can be edited
- Dashboard with the status of every script, the recent activity and the latest commits
- Public landing page (`LANDING_PAGE_ENABLED`)

### Changed

- The login page is part of the admin panel
- Commands are executed without a shell
- The history, the activity log, the webhooks and the users moved to the admin panel
- Signed-in users are redirected to the admin panel

### Removed

- Support for PHP 8.2
- Scripts in the environment file (`DEPLOY_SOURCES`, `DEPLOY_SCRIPTS`, `DEPLOY_DESCRIPTIONS`, `DEPLOY_VIEW`, `DEPLOY_CRITICAL_ACTIONS`, `DEPLOY_LIMITATION`)
- The previous user interface, its JSON endpoints and Vue

### Fixed

- The page is still shown if Bitbucket is not reachable

### Security

- Only admins see the commands of scripts in the details and the export of the activity log

## [7.2.0] - 2025-12-20

### Added

- Support for PHP 8.5

### Changed

- Update dependencies

## [7.1.2] - 2025-10-11

### Changed

- Update dependencies

## [7.1.1] - 2025-07-26

### Changed

- Update dependencies

## [7.1.0] - 2025-07-05

### Added

- Webhooks of SourceHut

## [7.0.0] - 2025-06-14

### Added

- Roles for admins, developers and readers (`php artisan user:role`)
- Default role of new users (`AUTH_DEFAULT_ROLE`) and a mapping of provider groups to roles (`AUTH_ROLE_MAPPING`)
- User management for admins: change roles, approve and deactivate users
- Status of every environment: deployed commit and latest push
- Store the output and the exit code of every execution and show it live
- Page for the activity log with filters, search and CSV export
- Delete old entries of the activity log (`ACTIVITY_LOG_RETENTION_DAYS`)

### Changed

- New users can only read until an admin assigns another role, existing users become admins

## [6.0.0] - 2025-03-30

### Changed

- Upgrade to Laravel 12
- Adopt the skeleton of Laravel 12 and upgrade to Vite 6
- Replace `MAIL_ENCRYPTION` with `MAIL_SCHEME`

## [5.2.0] - 2025-02-01

### Added

- Activity log for actions, webhooks and logins
- Show the latest activity on the start page

## [5.1.0] - 2024-12-21

### Added

- Support for PHP 8.4

### Changed

- Update dependencies

## [5.0.0] - 2024-12-14

### Added

- Descriptions for the actions (`DEPLOY_DESCRIPTIONS`)
- Confirmation dialog for critical actions
- Execution history
- Manage webhooks in the user interface, including their latest deliveries

### Changed

- New layout with Bootstrap 5.3, responsive navigation, toasts and dark mode
- All assets are served by the application itself, the default logo is a local file
- New login page with a button for every enabled provider
- New deploy page: actions as cards, list or compact dropdown
- Reload the commits in the background instead of the whole page

### Removed

- Bootstrap 4, jQuery and Popper from a CDN
- Old views, unused translations and the empty favicon

### Fixed

- Show an error message instead of an error page if a script exceeds its time limit

### Security

- Send a strict Content Security Policy

## [4.1.1] - 2024-08-24

### Changed

- Update dependencies

## [4.1.0] - 2024-06-15

### Added

- Maximum lifetime of sessions
- Critical actions require a recent login (`DEPLOY_CRITICAL_ACTIONS`)

### Security

- Encrypt sessions in new installations

## [4.0.0] - 2024-04-14

### Changed

- Upgrade to Laravel 11 and PHPUnit 11
- Adopt the slim application structure of Laravel 11

### Removed

- Support for PHP 8.1
- Bitbucket Cloud webhooks with the secret in the URL
- The unused API route `/api/user` and Laravel Sanctum

## [3.9.1] - 2024-03-09

### Changed

- Update dependencies

## [3.9.0] - 2024-02-17

### Added

- Generic webhooks with a configurable signature and configurable paths

## [3.8.0] - 2023-12-23

### Added

- Support for PHP 8.3

### Changed

- Update dependencies, assets are built with Vite 5

## [3.7.0] - 2023-11-18

### Added

- Verify the signature of Bitbucket Cloud webhooks

### Deprecated

- Passing the secret of a Bitbucket Cloud webhook in the URL

## [3.6.1] - 2023-10-07

### Changed

- Update dependencies, assets are built with Vite 4
- Use the new name Microsoft Entra ID in the documentation

## [3.6.0] - 2023-09-09

### Added

- Slack login restricted to workspaces

## [3.5.0] - 2023-08-19

### Added

- Webhooks from Forgejo and Codeberg

## [3.4.0] - 2023-07-02

### Added

- Login with every OpenID Connect provider that supports discovery, optionally restricted to groups or roles
- Presets for Keycloak and authentik

## [3.3.0] - 2023-06-10

### Added

- Azure DevOps webhooks

## [3.2.1] - 2023-05-27

### Changed

- Update dependencies

## [3.2.0] - 2023-05-06

### Added

- Gitea and Forgejo login, optionally restricted to organizations

## [3.1.0] - 2023-04-15

### Added

- Webhooks from Bitbucket Server and Data Center

## [3.0.0] - 2023-03-19

### Changed

- Upgrade to Laravel 10
- Adopt the skeleton of Laravel 10 with native types

### Removed

- Support for PHP 8.0
- `/webhook/bitbucket`, `DEPLOY_WEBHOOK_SOURCES` and `DEPLOY_WEBHOOK_SECRET`, see the upgrade guide in the README

## [2.14.0] - 2023-02-25

### Added

- Google login restricted to Google Workspace domains

## [2.13.0] - 2023-02-04

### Added

- Gogs webhooks

## [2.12.0] - 2023-01-14

### Added

- Support for PHP 8.2

## [2.11.1] - 2022-12-10

### Changed

- Update dependencies

### Removed

- fruitcake/laravel-cors, the middleware is part of Laravel

## [2.11.0] - 2022-11-26

### Added

- Microsoft login for a single Azure AD tenant, optionally restricted to groups

## [2.10.0] - 2022-11-05

### Added

- Gitea webhooks

## [2.9.0] - 2022-10-15

### Added

- GitLab login for GitLab.com and self-managed instances, optionally restricted to groups

## [2.8.0] - 2022-09-24

### Added

- GitLab webhooks

## [2.7.1] - 2022-09-11

### Added

- Dependabot configuration for Composer, npm and GitHub Actions

### Changed

- The code is analysed with Larastan instead of Psalm

## [2.7.0] - 2022-08-28

### Added

- GitHub login
- The GitHub login can be restricted to members of organizations and teams

## [2.6.0] - 2022-07-30

### Added

- Buttons are disabled while a form is submitted

### Changed

- The assets are built with Vite instead of Laravel Mix, run `npm ci && npm run build`

### Removed

- Unused JavaScript dependencies (axios, lodash)

## [2.5.0] - 2022-07-23

### Added

- GitHub webhooks

## [2.4.1] - 2022-07-16

### Changed

- The code is formatted with Laravel Pint instead of PHP CS Fixer and StyleCI

## [2.4.0] - 2022-06-26

### Added

- Users and their social accounts are stored in the database
- Sign out button
- Login providers can be enabled separately and have their own allowlist of domains and users
- `AUTH_REQUIRE_APPROVAL` and `php artisan user:approve` to approve new users
- Log channel `logins` with successful and rejected logins

### Changed

- The allowlist is checked during the login, rejected users return to the login page
- `DEPLOY_ALLOWED_USERS` is now called `AUTH_BITBUCKET_ALLOWED_DOMAINS`, the old name still works
- The callback URL is `/login/callback/bitbucket`, `/login/callback` still works

## [2.3.0] - 2022-06-18

### Added

- Webhook drivers: webhooks are stored in the database with an encrypted secret and have their own URL
- `php artisan webhook:create`
- Webhook pushes are processed by a queued job

### Changed

- A database is required, run `php artisan migrate`

### Deprecated

- `/webhook/bitbucket`, `DEPLOY_WEBHOOK_SOURCES` and `DEPLOY_WEBHOOK_SECRET`, use a webhook with the `bitbucket`
  provider instead

## [2.2.0] - 2022-05-28

### Added

- Support for PHP 8.1

## [2.1.0] - 2022-05-14

### Added

- Bitbucket webhook, translations and automatic page reload from the Laravel 7 line
- Login page, error pages and German translations of the credits
- `DEPLOY_SCRIPT_TIMEOUT` and the `scripts` log channel
- Zhylon credits on every page
- Feature tests, executed by GitHub Actions

### Changed

- New README
- `DEPLOY_ALLOWED_USERS` ignores upper and lower case, rejected users see an error page (403)

### Fixed

- Routes and Bitbucket login, both were broken since 2.0
- The script of the selected environment is executed
- Commands may contain colons
- Failing scripts are reported
- The weekday limitation is checked on the server

### Security

- The webhook secret is compared in constant time

## [2.0] - 2022-02-21

Historical entry based on the original commits.

### Changed

- Upgrade to Laravel 9 and PHP 8.0

## [1.7.1] - 2022-04-29

Historical entry based on the original commits, Laravel 7 line.

### Added

- Bitbucket webhook

## [1.7.0] - 2022-04-28

Historical entry based on the original commits, Laravel 7 line.

### Added

- Translations and automatic page reload
