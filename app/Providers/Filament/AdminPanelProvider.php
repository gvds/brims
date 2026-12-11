<?php

namespace App\Providers\Filament;

use AchyutN\FilamentLogViewer\FilamentLogViewer;
use App\Filament\Admin\Pages\Dashboard;
use Croustibat\FilamentJobsMonitor\FilamentJobsMonitorPlugin;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->login(fn() => abort(404))
            ->globalSearch(false)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->plugins([
                FilamentJobsMonitorPlugin::make(),
                FilamentLogViewer::make(),
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\Filament\Admin\Resources')
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\Filament\Admin\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                'User Management',
                'Utilities',
                'Storage',
                'System',
            ])
            ->navigationItems([
                NavigationItem::make('Main Panel')
                    ->url('/')
                    ->icon('heroicon-o-home')
                    ->sort(1),
                NavigationItem::make('Cryostore')
                    ->url('/cryostore')
                    ->icon('heroicon-o-sparkles')
                    ->sort(6)
                    ->visible(fn(): bool => Auth::user()->canAccessPanel(Filament::getPanel('cryostore'))),
            ])
            ->databaseNotifications()
            ->discoverWidgets(in: app_path('Filament/Admin/Widgets'), for: 'App\Filament\Admin\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->resourceCreatePageRedirect('index')
            ->resourceEditPageRedirect('index')
            ->maxContentWidth('full')
            ->sidebarCollapsibleOnDesktop()
            ->spa()
            ->spaUrlExceptions([
                '*/',
                '*/project*',
                '*/cryostore*',
            ])
            ->unsavedChangesAlerts()
            ->sidebarWidth('15rem');
    }
}
