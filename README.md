# PHP Source Deployer

A small Laravel web UI to trigger deployments on a remote machine.

> The history from May 2022 onwards was reconstructed in 2026.

## Description

This tool is helpful if you need to update your source code on a remote machine and have no access to a
shell on that server. An authorized user presses a button in the admin panel and the application executes the script
you configured for it. Scripts can also be triggered by a webhook of your repository provider.

**The application executes shell commands. Make sure only authorized users have access to it.**
If you need more than that, have a look at [Forge](https://forge.laravel.com/),
[Envoyer](https://envoyer.io/) or [Zhylon](https://zhylon.de/).

## Features

- Execute predefined scripts or create flag files for other processes
- See the deployed commit of every script and whether it is up to date
- Show the latest commits of a Bitbucket repository and highlight the deployed one
- Manage webhooks and inspect their latest deliveries
- Searchable activity log of actions, webhooks, logins and changes of users with CSV export
- See who executed which script and follow its output in the browser
- Admin panel built with [Filament](https://filamentphp.com/), responsive with light and dark mode
- Roles for admins, developers and readers
- Limit scripts to certain roles and weekdays
- Require a recent login for critical actions
- Sign in with Bitbucket, GitHub, GitLab, Gitea, Forgejo, Microsoft, Google, Slack, Keycloak, authentik or
  any other OpenID Connect provider, restricted to the email domains or users you allow
- Deploy automatically with webhooks from Bitbucket (Cloud and Data Center), GitHub, GitLab, Gitea,
  Forgejo, Gogs, Azure DevOps, SourceHut and every other service that signs its requests

## Requirements

- PHP 8.6 or newer with the extensions `intl`, `mbstring` and `sodium`
- Laravel 13 (installed by Composer)
- A database supported by Laravel (SQLite is sufficient)
- Node.js 24, 26 or newer to build the assets

## Installation

```bash
composer create-project tobymaxham/deploy-source
cd deploy-source
php artisan key:generate
npm ci && npm run build
```

Configure the database in the `.env` file and create the tables:

```bash
php artisan migrate
```

Point the document root of your web server to the `public` directory and configure the `.env` file. Sign in once and make
yourself an [admin](#roles).

Old entries of the activity log are deleted by the [scheduler](https://laravel.com/docs/scheduling#running-the-scheduler)
of Laravel, which needs a cron entry:

```
* * * * * cd /var/www/deploy-source && php artisan schedule:run >> /dev/null 2>&1
```

## Configuration

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_TIMEZONE` | Timezone of all dates and of the weekdays of the scripts, e.g. `Europe/Berlin` | `UTC` |
| `FILAMENT_PATH` | Path of the admin panel | `admin` |
| `LANDING_PAGE_ENABLED` | Show a public page with a login button on `/`, otherwise visitors are redirected to the login | `true` |
| `DEPLOY_SCRIPT_TIMEOUT` | Maximum runtime of a script in seconds | `300` |
| `WEBHOOK_GITHUB_ALLOW_SHA1` | Accept the SHA-1 signature of old GitHub Enterprise servers | `false` |
| `AUTH_REQUIRE_APPROVAL` | New users have to be approved by an admin or with `php artisan user:approve <email>` | `false` |
| `AUTH_DEFAULT_ROLE` | Role of new users: `admin`, `developer` or `reader` | `reader` |
| `AUTH_ROLE_MAPPING` | Role of new users by group: `provider:group=role,provider:group=role` | |
| `AUTH_SESSION_MAX_LIFETIME` | Users have to sign in again after this many minutes, even if they are active | `720` |
| `AUTH_CONFIRMATION_TIMEOUT` | Maximum age of the login in minutes to execute a critical action | `15` |
| `SESSION_LIFETIME` | Users are signed out after this many minutes without activity | `120` |
| `SESSION_SECURE_COOKIE` | Set it to `true` to send the session cookie only over HTTPS | |
| `AUTH_<PROVIDER>_ENABLED` | Show the provider on the login page | see `.env.example` |
| `AUTH_<PROVIDER>_ALLOWED_DOMAINS` | Email domains that may sign in with the provider | |
| `AUTH_<PROVIDER>_ALLOWED_USERS` | Email addresses that may always sign in with the provider | |
| `DEPLOY_ALLOWED_USERS` | Old name of `AUTH_BITBUCKET_ALLOWED_DOMAINS`, still supported | |
| `DEPLOY_LOGO` | Path of your logo in the `public` directory | `images/logo.svg` |
| `DEPLOY_LOGGING_CHANNEL` | Log channel for executed scripts | `scripts` |
| `DEPLOY_REFRESH_PAGE` | Reload the commits after this many seconds, `0` disables it | `600` |
| `DEPLOY_REFRESH_ACTIVITY` | Reload the activity log after this many seconds, `0` disables it | `10` |
| `ACTIVITY_LOG_RETENTION_DAYS` | Delete the entries of the activity log after this many days, `0` keeps them | `365` |
| `DEPLOY_REMOTE_VERSION_URL` | URL returning the deployed commit as JSON: `{"commit": "abc1234"}` | |
| `DEPLOY_CACHE_REMOTE_VERSION` | Cache lifetime of the deployed commit in seconds | `100` |
| `DEPLOY_CACHE_COMMITS` | Cache lifetime of the commit list in seconds | `30` |
| `DEPLOY_BITBUCKET_USERNAME` | Workspace of the repository | |
| `DEPLOY_BITBUCKET_REPONAME` | Name of the repository | |
| `DEPLOY_BITBUCKET_BASEBRANCH` | Branch of the commit list | |
| `DEPLOY_BITBUCKET_PAGELEN` | Commits per page | `6` |
| `DEPLOY_BITBUCKET_AUTH_USERNAME` | Username for the Bitbucket API | |
| `DEPLOY_BITBUCKET_AUTH_PASSWORD` | App password for the Bitbucket API | |

## Usage

The public page `/` only contains a login button, everything else requires a login. Signed-in users are redirected to the
admin panel at `/admin`.

Admins manage the scripts on the page "Scripts" of the admin panel. A script either executes a command or creates a flag
file for another process, e.g. a cron job of the root user. The settings define who may execute it and on which weekdays,
in the timezone `APP_TIMEZONE`. Commands are executed without a shell in the directory of the application, use
`sh -c '...'` if you need pipes, variables or several commands.

Open the page "Deploy" and press the button of a script. Locked scripts show the reason. The page "History" shows all
executions. Open an execution to see the output of the script, it is updated while the script is running. **All users can
read the output**, so your scripts should not print any secrets. The output is also written to
`storage/logs/scripts-*.log`.

Scripts are executed by the queue. With the default `QUEUE_CONNECTION=sync` the browser waits until the script is
finished. Use the `database` connection for longer scripts and keep a worker running:

```bash
php artisan queue:work --timeout=360
```

The page "Activity" lists all actions, webhooks, logins and changes of users and scripts. It can be filtered and searched, admins and
developers can export the result as CSV file. Only admins see the commands of changed scripts.

The dashboard shows the latest activity and compares the deployed commit of every script with the latest commit that was pushed to a webhook of
this script. Webhooks deploy the commit they received. For executions by users, the application assumes that your
script checks out the latest pushed commit. The latest commits are listed as well if
`DEPLOY_BITBUCKET_USERNAME` and `DEPLOY_BITBUCKET_REPONAME` are configured.

Scripts with the option "Requires confirmation" can only be executed shortly after a login. If the login is older than
`AUTH_CONFIRMATION_TIMEOUT`, you have to sign in with your provider again. Microsoft and OpenID Connect providers are
instructed to ask for the credentials, other providers may confirm an existing session without a password.

## Webhooks

Admins create webhooks on the page "Webhooks" of the admin panel. It shows the URL and the generated secret for the settings
of your repository provider. The secret is only shown once, generate a new one if you lost it. The page of a webhook
also lists the latest deliveries and why nothing happened: requests with an invalid signature are "rejected", events
and branches that do not match the settings are "ignored".

The repository and the branch are optional and support wildcards such as `release/*`. You can also create a webhook on
the command line with the name of a script:

```bash
php artisan webhook:create <provider> staging --repository=zhylon/deploy-source --branch=main
```

Pushes are processed by the queue. With the default `QUEUE_CONNECTION=sync` the script runs before the
webhook is answered, which exceeds the time limit of most providers. Use the `database` connection for
longer scripts and keep a worker running:

```bash
php artisan queue:work --timeout=360
```

### Bitbucket

Create the webhook with the provider `bitbucket`. Then add it in *Repository settings → Webhooks* with the
printed URL, the printed secret and the trigger "Repository push".

### GitHub

Create the webhook with the provider `github`. Then add it in *Settings → Webhooks* of the repository:

- Payload URL: the printed URL
- Content type: `application/json`
- Secret: the printed secret
- Events: "Just the push event"

GitHub signs every request (`X-Hub-Signature-256`) and sends a ping that is answered with "pong".

### GitLab

Create the webhook with the provider `gitlab`. Then add it in *Settings → Webhooks* of the project (GitLab.com or
self-managed) with the printed URL, the printed secret as "Secret token" and the trigger "Push events".

GitLab 19.0 and newer can sign the requests, which is more secure than the secret token. Select *Generate signing token*
in the settings of the webhook, save it, and enter the token with the button "Enter signing token" on the page of the
webhook in the admin panel. From then on, only signed requests that are not older than five minutes are accepted and you
can remove the secret token in GitLab. On the command line, use `--secret=whsec_...`.

### Gitea

Create the webhook with the provider `gitea`. Then add a webhook of the type "Gitea" in *Settings → Webhooks* of the
repository with the printed URL, the method `POST`, the content type `application/json`, the printed secret and
"Push Events". Gitea signs every request (`X-Gitea-Signature`).

### Gogs

Create the webhook with the provider `gogs`. Then add a webhook of the type "Gogs" in *Settings → Webhooks* of the
repository with the printed URL, the content type `application/json`, the printed secret and "Just the push event".

### Bitbucket Server and Data Center

Create the webhook with the provider `bitbucket-server`. Then add it in *Repository settings → Webhooks* with the
printed URL, the printed secret and the event "Repository: Push". The repository is written as `project-key/slug`.
Some versions do not sign the request of the button "Test connection", which is answered with the status 403.

### Azure DevOps

Create the webhook with the provider `azure-devops`. Then add a subscription of the type "Web Hooks" in
*Project settings → Service hooks* with the trigger "Code pushed" and the printed URL. Azure DevOps does not sign its
requests. Either enter the printed secret as password of the basic authentication (the username is ignored) or add
the HTTP header `X-Webhook-Secret:<secret>`. The repository is written as `project/repository`.

### Forgejo and Codeberg

Create the webhook with the provider `forgejo`. Then add a webhook of the type "Forgejo" in *Settings → Webhooks* of
the repository with the printed URL, the content type `application/json`, the printed secret and the trigger "Push
events". Forgejo versions before 1.19 only send the headers of Gitea, they are supported as well.

### SourceHut

Create the webhook with the provider `sourcehut`, the repository `~user/name` and the branch. SourceHut signs its
requests, but every user of SourceHut can create such requests. Therefore the secret has to be added to the URL. Create
the subscription in the [GraphQL playground](https://git.sr.ht/graphql) of git.sr.ht:

```graphql
mutation {
  createGitWebhook(config: {
    repositoryID: 1234
    events: [GIT_POST_RECEIVE]
    url: "https://deploy.example.com/webhooks/sourcehut/1?secret=<secret>"
    query: """
      query {
        webhook {
          event
          ... on GitEvent {
            repository { name owner { canonicalName } }
            updates {
              ref { name }
              new { id ... on Commit { message author { name email } } }
            }
          }
        }
      }
    """
  }) { id }
}
```

`query { repository(name: "deploy-source") { id } }` returns the ID of your repository. Set `WEBHOOK_SOURCEHUT_PUBLIC_KEY`
if you use your own instance. The first push of a new branch is ignored, because SourceHut does not report its name.

### Generic webhooks

Create the webhook with the provider `generic` for services without an own driver. The service has to send a JSON body
and a header with the hexadecimal HMAC of the raw body, calculated with the printed secret. The settings apply to all
generic webhooks:

| Variable                          | Default                | Description                                        |
|-----------------------------------|------------------------|----------------------------------------------------|
| `WEBHOOK_GENERIC_HEADER`          | `X-Signature`          | Header with the signature                          |
| `WEBHOOK_GENERIC_ALGORITHM`       | `sha256`               | `sha1`, `sha256` or `sha512`                       |
| `WEBHOOK_GENERIC_PREFIX`          |                        | Text in front of the signature, e.g. `sha256=`     |
| `WEBHOOK_GENERIC_REPOSITORY_PATH` | `repository.full_name` | Path of the repository in the body                 |
| `WEBHOOK_GENERIC_BRANCH_PATH`     | `ref`                  | Path of the branch, `refs/heads/` is removed       |
| `WEBHOOK_GENERIC_COMMIT_PATH`     | `after`                | Path of the commit hash                            |

## Authentication

Users sign in with an OAuth provider and are stored in the database. One user can have several providers, they
are linked by the verified email address.

Every provider has its own allowlist. Listed users may always sign in, everybody else has to fulfill **all**
configured restrictions. **Without any restriction nobody is allowed to sign in.** Lists are separated by commas
or semicolons. Successful and rejected logins are written to `storage/logs/logins-*.log`.

### Roles

| Role | Permissions |
|------|-------------|
| `admin` | Everything, including the management of webhooks and users |
| `developer` | Execute actions, see the commits, the history and the activity log |
| `reader` | See the commits, the history and the activity log |

New users get the role `AUTH_DEFAULT_ROLE`. Appoint the first admin on the command line after the first login:

```bash
php artisan user:role jane@example.com admin
```

Admins change the roles on the page "Users" and deactivate users that should no longer have access. The last admin can
not be removed. All changes are recorded in the activity log.

`AUTH_ROLE_MAPPING` assigns another role to the members of a group. The highest matching role wins:

```dotenv
AUTH_ROLE_MAPPING="github:zhylon/ops=admin,github:zhylon=developer,oidc:deployers=developer"
```

| Provider | Group |
|----------|-------|
| `github` | Organization or `organization/team-slug` |
| `gitlab` | Full path of the group |
| `gitea` | Organization |
| `microsoft` | Object ID of the group, the token needs the groups claim |
| `oidc`, `keycloak`, `authentik` | Name in the groups claim |

The mapping is only evaluated at the first login. It does not replace the allowlist of the provider and does not change
the role of existing users.

### Bitbucket

Create an OAuth consumer in *Workspace settings → OAuth consumers* with the callback URL
`https://deploy.example.com/login/callback/bitbucket` and the permissions "Account: Email" and "Account: Read".

```dotenv
AUTH_BITBUCKET_ENABLED=true
AUTH_BITBUCKET_ALLOWED_DOMAINS=example.com
AUTH_BITBUCKET_ALLOWED_USERS=
BITBUCKET_CLIENT_ID=
BITBUCKET_CLIENT_SECRET=
BITBUCKET_REDIRECT_URI="${APP_URL}/login/callback/bitbucket"
```

The previous callback URL `/login/callback` still works.

### GitHub

Create an OAuth app in *Settings → Developer settings → OAuth Apps* with the callback URL
`https://deploy.example.com/login/callback/github`. The scope `user:email` is requested automatically,
`read:org` only if organizations or teams are configured. If the organization restricts third-party access, an
owner has to approve the OAuth app.

```dotenv
AUTH_GITHUB_ENABLED=true
AUTH_GITHUB_ALLOWED_DOMAINS=example.com
AUTH_GITHUB_ALLOWED_USERS=
AUTH_GITHUB_ALLOWED_ORGANIZATIONS=zhylon
AUTH_GITHUB_ALLOWED_TEAMS=zhylon/deployers
GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
GITHUB_REDIRECT_URI="${APP_URL}/login/callback/github"
```

### GitLab

Create an application in *User settings → Applications*, in a group or on the instance with the callback URL
`https://deploy.example.com/login/callback/gitlab` and the scopes `read_user` and `openid`. `openid` is only
requested if groups are configured. Groups are written as full path, inherited memberships count.

```dotenv
AUTH_GITLAB_ENABLED=true
AUTH_GITLAB_ALLOWED_GROUPS=zhylon/deployers
GITLAB_CLIENT_ID=
GITLAB_CLIENT_SECRET=
GITLAB_HOST=https://gitlab.com
GITLAB_REDIRECT_URI="${APP_URL}/login/callback/gitlab"
```

### Microsoft Entra ID (Azure AD)

Register an application in *Microsoft Entra ID → App registrations* for "Accounts in this organizational directory
only" with the web redirect URI `https://deploy.example.com/login/callback/microsoft` and the delegated permission
`User.Read`.

All users of the tenant may sign in, including invited guests, unless you configure further restrictions. The
multi-tenant endpoints `common`, `organizations` and `consumers` are rejected. To restrict the login to groups, add
the "groups" claim to the ID token in *Token configuration* and configure the object IDs of the groups.

```dotenv
AUTH_MICROSOFT_ENABLED=true
AUTH_MICROSOFT_ALLOWED_GROUPS=
MICROSOFT_CLIENT_ID=
MICROSOFT_CLIENT_SECRET=
MICROSOFT_TENANT_ID=
MICROSOFT_REDIRECT_URI="${APP_URL}/login/callback/microsoft"
```

### Google

Create an OAuth client ID of the type "Web application" in the
[Google Cloud Console](https://console.cloud.google.com/apis/credentials) with the redirect URI
`https://deploy.example.com/login/callback/google`. The default scopes `openid`, `profile` and `email` are sufficient.

`AUTH_GOOGLE_ALLOWED_DOMAINS` contains the domains of your Google Workspace. Private Google accounts with an address
of the domain are rejected, add them to `AUTH_GOOGLE_ALLOWED_USERS` if necessary.

```dotenv
AUTH_GOOGLE_ENABLED=true
AUTH_GOOGLE_ALLOWED_DOMAINS=example.com
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/login/callback/google"
```

### Gitea and Forgejo

Create an OAuth2 application in *Settings → Applications* with the redirect URI
`https://deploy.example.com/login/callback/gitea`. The label is shown on the login page, e.g. "Codeberg".

```dotenv
AUTH_GITEA_ENABLED=true
AUTH_GITEA_LABEL=Gitea
AUTH_GITEA_ALLOWED_ORGANIZATIONS=zhylon
GITEA_CLIENT_ID=
GITEA_CLIENT_SECRET=
GITEA_INSTANCE_URL=https://gitea.com
GITEA_REDIRECT_URI="${APP_URL}/login/callback/gitea"
```

### OpenID Connect

Every identity provider with OpenID Connect Discovery is supported. Register a confidential client for the
authorization code flow with the callback URL `https://deploy.example.com/login/callback/oidc`. The issuer is the URL
in front of `/.well-known/openid-configuration`.

The provider has to send the claim `email_verified`, otherwise the login is rejected. Groups or roles are read from
the claim in `AUTH_OIDC_GROUPS_CLAIM`, nested claims are separated by dots. If a scope is needed to receive the claim,
add it to `AUTH_OIDC_SCOPES` (separated by spaces).

```dotenv
AUTH_OIDC_ENABLED=true
AUTH_OIDC_LABEL="Single Sign-On"
AUTH_OIDC_ALLOWED_GROUPS=deployers
AUTH_OIDC_GROUPS_CLAIM=groups
AUTH_OIDC_SCOPES=
OIDC_CLIENT_ID=
OIDC_CLIENT_SECRET=
OIDC_ISSUER=https://id.example.com
OIDC_REDIRECT_URI="${APP_URL}/login/callback/oidc"
```

### Keycloak

Create an OpenID Connect client in your realm with "Client authentication" enabled, the "Standard flow" and the
redirect URI `https://deploy.example.com/login/callback/keycloak`. To restrict the login to groups, add a mapper of
the type "Group Membership" with the claim name `groups`. To use realm roles instead, set
`AUTH_KEYCLOAK_GROUPS_CLAIM=realm_access.roles` and add the roles to the ID token.

```dotenv
AUTH_KEYCLOAK_ENABLED=true
AUTH_KEYCLOAK_ALLOWED_GROUPS=deployers
KEYCLOAK_CLIENT_ID=
KEYCLOAK_CLIENT_SECRET=
KEYCLOAK_BASE_URL=https://id.example.com
KEYCLOAK_REALM=zhylon
KEYCLOAK_REDIRECT_URI="${APP_URL}/login/callback/keycloak"
```

### authentik

Create an OAuth2/OpenID provider with the client type "Confidential" and the redirect URI
`https://deploy.example.com/login/callback/authentik` and an application that uses it. The groups are part of the
default scope `profile`.

```dotenv
AUTH_AUTHENTIK_ENABLED=true
AUTH_AUTHENTIK_ALLOWED_GROUPS=deployers
AUTHENTIK_CLIENT_ID=
AUTHENTIK_CLIENT_SECRET=
AUTHENTIK_BASE_URL=https://id.example.com
AUTHENTIK_APPLICATION=deploy-source
AUTHENTIK_REDIRECT_URI="${APP_URL}/login/callback/authentik"
```

### Slack

Create an app on [api.slack.com/apps](https://api.slack.com/apps) and add the redirect URL
`https://deploy.example.com/login/callback/slack` as well as the user token scopes `identity.basic`, `identity.email`,
`identity.team` and `identity.avatar` in *OAuth & Permissions*. The ID of your workspace starts with `T` and is part
of the URL if you open Slack in the browser. It is required, users of other workspaces are always rejected.

```dotenv
AUTH_SLACK_ENABLED=true
AUTH_SLACK_ALLOWED_TEAMS=T0G9PQBBK
SLACK_CLIENT_ID=
SLACK_CLIENT_SECRET=
SLACK_REDIRECT_URI="${APP_URL}/login/callback/slack"
```

## Upgrading

See the [changelog](CHANGELOG.md). Update the code, run `composer install --no-dev`,
`npm ci && npm run build`, `php artisan migrate --force` and compare your `.env`
file with `.env.example`.

### From 9.x to 10.0

- PHP 8.6 is required, support for PHP 8.3, 8.4 and 8.5 was removed. Laravel 13 is still required. Update PHP for the web
  server, the queue worker and the scheduler, then run `composer install --no-dev && php artisan migrate --force`.
- Only the latest PHP and Laravel versions are supported from now on. Use version 9 if you can not update PHP yet.
- Build the assets with Node.js 24 or newer, older versions are no longer supported by Node.js or not tested anymore.

### From 8.x to 9.0

- Laravel 13 is required, PHP 8.3 is still the minimum. Run `composer install --no-dev && php artisan migrate --force`.
- Vite 8 needs Node.js 20.19, 22.12 or newer. Run `npm ci && npm run build`.
- All users have to sign in again: the session cookie was renamed and sessions are stored as JSON. Set `SESSION_COOKIE`,
  `CACHE_PREFIX` and `REDIS_PREFIX` if other tools depend on the previous names.
- `POSTMARK_TOKEN` was renamed to `POSTMARK_API_KEY`.

### From 7.x to 8.0

- PHP 8.3 is required, support for PHP 8.2 was removed. The extension `intl` is needed as well.
- Scripts are stored in the database. Copy the scripts, labels, descriptions, critical actions and weekdays from your
  `.env` file and check the result on the page "Scripts" of the admin panel:

  ```bash
  php artisan migrate --force
  php artisan scripts:import-env
  ```

  The variables `DEPLOY_SOURCES`, `DEPLOY_SCRIPTS`, `DEPLOY_DESCRIPTIONS`, `DEPLOY_VIEW`, `DEPLOY_CRITICAL_ACTIONS` and
  `DEPLOY_LIMITATION` are not used anymore and can be removed afterwards. Commands that need a shell are wrapped in `sh -c '...'`. Webhooks keep working, because the names do not change.
- Users sign in at `/admin/login`. The callback URLs did not change, there is nothing to do in the settings of your login
  providers.
- The pages `/history`, `/activity/log`, `/settings/webhooks` and `/settings/users` as well as the JSON endpoints `/commits`
  and `/activity` were removed, update your bookmarks.
- `/` is a public landing page without any data. Set `LANDING_PAGE_ENABLED=false` to redirect visitors to the login.
- Vue was removed and the views were replaced. Your own changes have to be ported to Filament.
- Longer scripts need a queue worker, otherwise the browser waits for them. See [Usage](#usage).
- The interface moved to an admin panel at `/admin`, change the path with `FILAMENT_PATH`. Its assets are published by
  `composer install`.

### From 6.x to 7.0

- Every user has a role. Run `php artisan migrate --force`, all existing users become admins and keep their access.
- New users are readers and can not execute actions unless you change `AUTH_DEFAULT_ROLE`. Change the role on the page
  "Users" or with `php artisan user:role <email> developer`.
- The output of the scripts is stored in the database and can be read by all users. Make sure that your scripts do not
  print secrets.
- Entries of the activity log are deleted after 365 days if the scheduler is running, change it with
  `ACTIVITY_LOG_RETENTION_DAYS`.

### From 5.x to 6.0

- Laravel 12 is required, PHP 8.2 is still the minimum. Run `composer install --no-dev && php artisan migrate --force`
  and `npm ci && npm run build`.
- `MAIL_ENCRYPTION` was replaced by `MAIL_SCHEME`. Leave it empty or use `smtps`.
- The private disk `local` now uses the directory `storage/app/private`. Move your own files from `storage/app` if you
  use this disk.

### From 4.x to 5.0

- The user interface was rebuilt with Bootstrap 5.3 and Vue 3. Build the assets: `npm ci && npm run build`.
- Run `php artisan migrate`, the execution history and the webhook deliveries are stored in new tables.
- `DEPLOY_LOGO` is the path of a file in the `public` directory. Logos on other hosts are blocked by the new Content
  Security Policy.
- `DEPLOY_REFRESH_PAGE` only reloads the commits instead of the whole page.
- Changed views have to be adapted to the new layout component `<x-layout>`. Inline scripts and styles need the nonce
  of the Content Security Policy.
- All settings of the actions in the `.env` file stay the same.

### From 3.x to 4.0

- PHP 8.2 is required, support for PHP 8.1 was removed.
- The application uses Laravel 11. If you changed the code, follow the
  [upgrade guide](https://laravel.com/docs/11.x/upgrade). The application uses the new slim structure, middleware and
  routing are configured in `bootstrap/app.php`.
- Rename the following variables in your `.env`: `CACHE_DRIVER` to `CACHE_STORE`, `DATABASE_URL` to `DB_URL`.
- Bitbucket Cloud webhooks with the secret in the URL are rejected. Enter the secret in the repository settings and
  remove `?secret=<secret>` from the URL.
- The unused API route `/api/user` and Laravel Sanctum were removed. The table `personal_access_tokens` can be dropped.

### From 2.x to 3.0

- PHP 8.1 is required, support for PHP 8.0 was removed.
- The application uses Laravel 10. If you changed the code, follow the
  [upgrade guide](https://laravel.com/docs/10.x/upgrade).
- `/webhook/bitbucket`, `DEPLOY_WEBHOOK_SOURCES` and `DEPLOY_WEBHOOK_SECRET` were removed. Create a webhook for every
  branch with `php artisan webhook:create bitbucket <action> --branch=<branch>`, add the command to `DEPLOY_SCRIPTS`
  and replace the URL in the repository settings.

### From 1.7.x or 2.0

- `DEPLOY_ALLOWED_USERS` is required, otherwise nobody is allowed to sign in.
- `/login` shows a login page, the redirect to Bitbucket moved to `/login/redirect/bitbucket`.
- The log viewer at `/log` was removed.

## Security

If you discover a security vulnerability within this project, please send an e-mail to Tobias Maxham via
[security@zhylon.net](mailto:security@zhylon.net). All security vulnerabilities will be promptly addressed.

### Content Security Policy

The application only loads its own scripts, styles, fonts and images. The policy is sent by the middleware
`App\Http\Middleware\ContentSecurityPolicy`, inline scripts and styles need its nonce: `{{ Vite::cspNonce() }}`.
A custom logo has to be stored in the `public` directory.

## Support

- Built with ❤ by [Zhylon Systems](https://zhylon-systems.de)
- [Sponsor on GitHub](https://github.com/sponsors/TobyMaxham)
- [Buy me a coffee](https://buymeacoffee.com/tobymaxham)

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
