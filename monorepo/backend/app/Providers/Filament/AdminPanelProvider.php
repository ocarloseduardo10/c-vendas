<?php

namespace App\Providers\Filament;

use Awcodes\Curator\CuratorPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Painel administrativo C-Vendas — Filament 5.
 *
 * Identidade: laranja da loja (#FE980F) + logo oficial, modo claro/escuro,
 * sidebar agrupada por área de negócio e notificações em banco de dados.
 *
 * ACESSO: apenas usuários com o papel "admin" (User::canAccessPanel)
 * — separação total entre administrador e cliente da loja.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Identidade visual da loja: logo oficial + laranja #FE980F.
            ->brandName('C-Vendas')
            ->brandLogo(view('filament.brand-logo'))
            ->brandLogoHeight('2.75rem')
            ->favicon(asset('images/favicon.png'))
            ->colors([
                'primary' => Color::hex('#FE980F'),
            ])
            ->darkMode(true)
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->navigationGroups([
                'Catálogo',
                'Vendas',
                'Logística',
                'Conteúdo',
                'Sistema',
            ])
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth('full')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                \Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            // Biblioteca de mídia (upload de imagens + URLs do Unsplash).
            ->plugins([
                CuratorPlugin::make()
                    ->label('Mídia')
                    ->pluralLabel('Biblioteca de mídia')
                    ->navigationIcon('heroicon-o-photo')
                    ->navigationGroup('Conteúdo'),
            ])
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
            ]);
    }
}
