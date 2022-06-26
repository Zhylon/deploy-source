<?php

namespace App\Login;

use Illuminate\Support\Collection;

class LoginProviders
{
    /**
     * @return Collection<string, LoginProvider>
     */
    public function enabled(): Collection
    {
        return collect(config('login.providers'))
            ->filter(fn (array $config) => filter_var($config['enabled'], FILTER_VALIDATE_BOOLEAN))
            ->map(fn (array $config, string $name) => new $config['class']($name, $config));
    }

    public function find(string $name): ?LoginProvider
    {
        return $this->enabled()->get($name);
    }
}
