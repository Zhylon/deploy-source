<?php

namespace App\Filament\Pages\Auth;

use App\Login\LoginProviders;
use App\Login\LoginSession;
use Filament\Pages\SimplePage;

/**
 * Asks the user to sign in again before a critical action.
 */
class ConfirmLogin extends SimplePage
{
    protected string $view = 'filament.auth.login';

    public string $error = '';

    public function getTitle(): string
    {
        return __('Confirm your identity');
    }

    public function getSubheading(): string
    {
        return __('This action is critical. Please sign in again before you execute it.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $providers = app(LoginProviders::class);
        $current = $providers->find(LoginSession::provider(request()));

        // The provider may have been disabled in the meantime.
        return ['providers' => $current ? [$current] : $providers->enabled(), 'confirm' => true];
    }
}
