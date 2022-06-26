<?php

namespace App\Login\Providers;

use App\Login\LoginProvider;

/**
 * Socialite only returns the confirmed primary address of a Bitbucket account.
 */
class BitbucketLogin extends LoginProvider
{
}
