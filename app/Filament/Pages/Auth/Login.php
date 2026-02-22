<?php

namespace App\Filament\Pages\Auth;

use App\Login\LoginProviders;
use Filament\Facades\Filament;
use Filament\Pages\SimplePage;

/**
 * There are no passwords, users sign in with one of the enabled OAuth providers.
 */
class Login extends SimplePage
{
    protected string $view = 'filament.auth.login';

    public string $error = '';

    public function mount(): void
    {
        if (Filament::auth()->check()) {
            redirect()->intended(Filament::getUrl());
        }

        $this->error = (string) session('errors')?->first('login');
    }

    public function getTitle(): string
    {
        return __('Sign in');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['providers' => app(LoginProviders::class)->enabled(), 'confirm' => false];
    }
}
