<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(\App\Filament\Auth\AdminLogin::class)
            ->brandLogo(fn () => new HtmlString(view('filament.brand-logo')->render()))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('images/faviconlogo.png'))
            ->renderHook(
                'panels::auth.login.form.before',
                fn () => new HtmlString($this->getLoginNavHtml()),
            )
            ->colors([
                'primary' => Color::Blue,   // Main buttons, links, active states
                'success' => Color::Emerald,   // Success notifications
                'info' => Color::Sky,         // Info badges, tooltips
                'warning' => Color::Amber,     // Warning notices
                'danger' => Color::Rose,       // Delete buttons, errors
                'gray' => Color::Slate,        // Sidebar, borders, neutral
            ])
            ->font('Inter')                    // Modern font matching landing pages
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Team Management'),
                NavigationGroup::make('Organization Setup'),
                NavigationGroup::make('Modules'),
                NavigationGroup::make('Reporting'),
                NavigationGroup::make('Communication'),
                NavigationGroup::make('Tenant Admin'),
                NavigationGroup::make('Super Admin'),
                NavigationGroup::make('System Admin'),
            ])
            ->navigationItems([
                NavigationItem::make('Requests')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->group('Modules')
                    ->sort(3)
                    ->url('/admin/service-requests')
                    ->isActiveWhen(fn () => request()->is('admin/service-requests*') || request()->is('admin/request-type-configs*'))
                    ->visible(fn () => app()->bound('currentTenant') && app('currentTenant')),

                NavigationItem::make('Concerns Reported')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->group('Modules')
                    ->sort(4)
                    ->badge('Coming Soon', color: 'gray')
                    ->url('#')
                    ->isActiveWhen(fn () => false)
                    ->visible(fn () => app()->bound('currentTenant') && app('currentTenant')),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                // Custom widgets auto-discovered from app/Filament/Widgets/
            ])
            ->middleware([
                \App\Http\Middleware\IdentifyTenant::class, // Identify tenant BEFORE Filament checks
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
                \App\Http\Middleware\RedirectResidentsFromAdmin::class,
            ])
            ->plugins([
                \Saade\FilamentFullCalendar\FilamentFullCalendarPlugin::make()
                    ->selectable(false)
                    ->editable(false)
                    // Force site timezone so admins always see facility's local time
                    // regardless of their browser's timezone
                    ->timezone('America/Vancouver'),
            ]);
    }

    /**
     * Generate HTML for back-to-home and Sign Up links on the login page.
     * Sign Up link only appears on tenant subdomains.
     */
    private function getLoginNavHtml(): string
    {
        $homeUrl = url('/');
        $isTenant = app()->bound('currentTenant') && app('currentTenant');

        // Info message from redirect (e.g. resident using admin login)
        $infoHtml = '';
        $infoMessage = session('info');
        if ($infoMessage) {
            $escapedMessage = e($infoMessage);
            $infoHtml = <<<HTML
                <div style="margin-bottom:12px;padding:10px 14px;background-color:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;display:flex;align-items:center;gap:8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#2563eb" viewBox="0 0 20 20" style="flex-shrink:0;">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                    </svg>
                    <span style="font-size:13px;color:#1e40af;line-height:1.4;">{$escapedMessage}</span>
                </div>
            HTML;
        }

        $rightLinksHtml = '';
        if ($isTenant) {
            $signupUrl = url('/signup');
            $residentLoginUrl = url('/resident/login');
            $rightLinksHtml = <<<HTML
                <div style="display:flex;align-items:center;gap:6px;">
                    <a href="{$residentLoginUrl}" style="padding:6px 12px;background-color:#0d9488;color:#fff;font-size:12px;font-weight:500;border-radius:6px;text-decoration:none;white-space:nowrap;">Resident Login</a>
                    <a href="{$signupUrl}" style="padding:6px 12px;background-color:#059669;color:#fff;font-size:12px;font-weight:500;border-radius:6px;text-decoration:none;white-space:nowrap;">Sign Up</a>
                </div>
            HTML;
        }

        return <<<HTML
            {$infoHtml}
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
                <a href="{$homeUrl}" style="display:inline-flex;align-items:center;gap:4px;color:#6b7280;font-size:13px;font-weight:500;text-decoration:none;"
                   onmouseover="this.style.color='#059669'" onmouseout="this.style.color='#6b7280'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Home
                </a>
                {$rightLinksHtml}
            </div>
        HTML;
    }
}
