<?php

namespace App\Login;

use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\Response;

/**
 * An OAuth provider users can sign in with, including the rules who is allowed to.
 */
abstract class LoginProvider
{
    /**
     * @param  array<string, mixed>  $config
     */
    final public function __construct(protected readonly string $name, protected readonly array $config) {}

    public function name(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return $this->config['label'];
    }

    /**
     * The name of an icon of Bootstrap Icons.
     */
    public function icon(): string
    {
        return $this->config['icon'] ?? 'box-arrow-in-right';
    }

    /**
     * @param  bool  $confirm  Whether a signed in user has to confirm the identity
     */
    public function redirect(bool $confirm = false): Response
    {
        $driver = $this->driver();
        if ($driver instanceof AbstractProvider) {
            $driver->scopes($this->scopes())->with($this->parameters() + ($confirm ? $this->confirmationParameters() : []));
        }

        return $driver->redirect();
    }

    public function user(): SocialiteUser
    {
        /** @var SocialiteUser $user */
        $user = $this->driver()->user();

        return $user;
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

        return $results !== [] && ! in_array(false, $results, true);
    }

    protected function driver(): Provider
    {
        return Socialite::driver($this->name);
    }

    /**
     * Scopes that are needed in addition to the defaults of Socialite.
     *
     * @return array<int, string>
     */
    protected function scopes(): array
    {
        return [];
    }

    /**
     * Additional parameters of the authorization request.
     *
     * @return array<string, string>
     */
    protected function parameters(): array
    {
        return [];
    }

    /**
     * Parameters that force the provider to ask for the credentials again, if it supports that.
     *
     * @return array<string, string>
     */
    protected function confirmationParameters(): array
    {
        return [];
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
     * @return array<callable(SocialiteUser): bool>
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
