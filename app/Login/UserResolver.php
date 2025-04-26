<?php

namespace App\Login;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

/**
 * Finds or creates the user that belongs to an identity of a login provider.
 */
class UserResolver
{
    /**
     * Only call this method with an email address that was verified by the provider,
     * because the identity is linked to an existing user with the same address.
     */
    public function resolve(LoginProvider $provider, SocialiteUser $identity): User
    {
        return DB::transaction(function () use ($provider, $identity) {
            $id = (string) $identity->getId();
            $email = Str::lower((string) $identity->getEmail());

            $account = SocialAccount::where(['provider' => $provider->name(), 'provider_user_id' => $id])->first();
            $user = $account ? $account->user : User::firstOrNew(['email' => $email]);

            $user->name = $identity->getName() ?: $identity->getNickname() ?: $email;
            if (! $user->exists) {
                // There is no password login, the column only has to be filled.
                $user->password = Hash::make(Str::random(60));
                $user->role = $provider->role($identity);
                $user->approved_at = config('login.require_approval') ? null : now();
            }
            $user->last_login_at = now();
            $user->save();

            if (! $account) {
                $user->socialAccounts()->create(['provider' => $provider->name(), 'provider_user_id' => $id]);
            }

            return $user;
        });
    }
}
