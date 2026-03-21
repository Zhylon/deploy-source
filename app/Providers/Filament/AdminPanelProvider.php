<?php

namespace App\Providers\Filament;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Filament\Pages\Auth\ConfirmLogin;
use App\Filament\Pages\Auth\Login;
use App\Http\Middleware\EnsureLoginIsRecent;
use App\Http\Middleware\EnsureSessionIsFresh;
use App\Http\Middleware\EnsureUserIsApproved;
use App\Support\Deployer;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(trim((string) config('deployment.panel_path'), '/'))
            ->brandName(fn (): string => (string) config('app.name'))
            ->brandLogo(fn (): View => view('filament.brand'))
            ->favicon(fn (): string => Deployer::logo())
            ->login(Login::class)
            ->livewireComponents([ConfirmLogin::class])
            ->authenticatedRoutes(fn () => Route::get('/confirm-login', ConfirmLogin::class)->name('auth.confirm'))
            ->colors(['primary' => Color::Blue])
            // Nothing may be loaded from other hosts, neither fonts nor avatars.
            ->font('Inter Variable', provider: LocalFontProvider::class)
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            // Without this, a missing method of a policy would allow the action.
            ->strictAuthorization()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->pages([Dashboard::class])
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): HtmlString => new HtmlString('<link rel="manifest" href="'.e(route('manifest')).'">'))
            ->renderHook(PanelsRenderHook::FOOTER, fn (): View => view('filament.credits'))
            ->middleware([
                'web',
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Livewire has to repeat the checks for every request of a component.
            ->persistentMiddleware([EnsureLoginIsRecent::class])
            ->authMiddleware([
                EnsureUserIsApproved::class,
                Authenticate::class,
                EnsureSessionIsFresh::class,
            ], isPersistent: true);
    }
}
