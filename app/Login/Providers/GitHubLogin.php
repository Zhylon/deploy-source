<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;

/**
 * Socialite only returns the verified primary address of a GitHub account.
 */
class GitHubLogin extends LoginProvider
{
}
