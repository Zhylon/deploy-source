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
        /** @var Collection<string, LoginProvider> $providers */
        $providers = new Collection;

        foreach (config('login.providers') as $name => $config) {
            if (filter_var($config['enabled'], FILTER_VALIDATE_BOOLEAN)) {
                $providers->put($name, new $config['class']($name, $config));
            }
        }

        return $providers;
    }

    public function find(string $name): ?LoginProvider
    {
        return $this->enabled()->get($name);
    }
}
