<?php

namespace App\Login;

use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;

/**
 * An OAuth provider users can sign in with, including the rules who is allowed to.
 */
abstract class LoginProvider
{
    /**
     * @param  array<string, mixed>  $config
     */
    final public function __construct(protected string $name, protected array $config)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return $this->config['label'];
    }

    public function redirect(): Response
    {
        return $this->driver()->redirect();
    }

    public function user(): SocialiteUser
    {
        return $this->driver()->user();
    }

    /**
     * A listed user is always allowed. Everybody else has to fulfill all configured
     * restrictions, and at least one restriction has to be configured.
     */
    public function allows(SocialiteUser $user): bool
    {
        // The address identifies the user, so it must be known and verified.
        if (! $user->getId() || ! $user->getEmail() || ! $this->hasVerifiedEmail($user)) {
            return false;
        }

        $email = Str::lower($user->getEmail());
        if (in_array($email, $this->list('allowed_users'), true)) {
            return true;
        }

        $results = [];
        if ($domains = $this->list('allowed_domains')) {
            $results[] = in_array(Str::afterLast($email, '@'), $domains, true);
        }

        foreach ($this->restrictions() as $restriction) {
            if (in_array(false, $results, true)) {
                return false;
            }
            $results[] = $restriction($user);
        }

        return [] !== $results && ! in_array(false, $results, true);
    }

    protected function driver(): Provider
    {
        return Socialite::driver($this->name);
    }

    /**
     * Whether the provider guarantees that the address belongs to the user.
     */
    protected function hasVerifiedEmail(SocialiteUser $user): bool
    {
        return true;
    }

    /**
     * Additional configured restrictions, e.g. the membership in an organization.
     *
     * @return array<int, callable(SocialiteUser): bool>
     */
    protected function restrictions(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    protected function list(string $key): array
    {
        return collect(preg_split('/[;,]/', (string) ($this->config[$key] ?? '')))
            ->map(fn ($item) => Str::lower(trim($item)))
            ->filter()
            ->values()
            ->all();
    }
}
