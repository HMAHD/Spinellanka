<?php

namespace App\Providers\Filament;

use App\Domain\Identity\Services\MfaPolicyService;
use App\Domain\Media\Services\BrandMediaService;
use App\Domain\Operations\Services\ProviderReadinessService;
use App\Domain\Settings\Services\RuntimeProviderConfig;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Dashboard;
use App\Http\Middleware\EnsureActiveStaff;
use App\Http\Middleware\EnsurePasswordReplaced;
use App\Http\Middleware\StaffSecurityHeaders;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(fn (): string => app(RuntimeProviderConfig::class)->siteName().' Operations')
            ->brandLogo(fn (): ?string => app(BrandMediaService::class)->resolve('brand.logo_light')['url'])
            ->darkModeBrandLogo(fn (): ?string => app(BrandMediaService::class)->resolve('brand.logo_dark')['url'])
            ->brandLogoHeight('2rem')
            ->favicon(fn (): ?string => app(BrandMediaService::class)->resolve('brand.favicon')['url'])
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->spa()
            ->sidebarCollapsibleOnDesktop()
            ->font('Allo', asset('fonts/allo/admin.css'), LocalFontProvider::class)
            ->login(Login::class)
            ->multiFactorAuthentication([
                AppAuthentication::make()
                    ->codeWindow(1)
                    ->recoverable(),
            ], isRequired: fn (): bool => app(MfaPolicyService::class)->isMfaRequired())
            ->colors([
                'primary' => Color::hex('#0C1445'),
                'warning' => Color::Amber,
            ])
            ->navigationGroups([
                NavigationGroup::make('Overview'),
                NavigationGroup::make('Operations'),
                NavigationGroup::make('Catalog & Fleet'),
                NavigationGroup::make('Offers & Promotions'),
                NavigationGroup::make('Pricing & Policies'),
                NavigationGroup::make('Privacy & Compliance'),
                NavigationGroup::make('Audit & Security'),
                NavigationGroup::make('Staff Administration'),
                NavigationGroup::make('System'),
            ])
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                fn (): ?View => auth()->user()?->is_demo_account
                    ? view('filament.components.demo-account-banner')
                    : (app(ProviderReadinessService::class)->hasSyntheticStagingState()
                        ? view('filament.components.synthetic-state-banner')
                        : null),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->middleware([
                StaffSecurityHeaders::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureActiveStaff::class,
                EnsurePasswordReplaced::class,
            ]);
    }
}
