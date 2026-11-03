<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\LatestDonationsWidget;
use App\Filament\Widgets\LatestOrphansWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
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
            ->brandName('جمعية كافل اليتيم الخيرية')
            ->login()
            ->profile(\App\Filament\Pages\Auth\EditProfile::class, isSimple: false)
            ->userMenuItems([
                'profile' => \Filament\Navigation\MenuItem::make()
                    ->label('الملف الشخصي والحساب')
                    ->icon('heroicon-o-user-circle'),
            ])
            ->navigationItems([
                \Filament\Navigation\NavigationItem::make('الملف الشخصي والحساب')
                    ->url(fn (): string => filament()->getProfileUrl())
                    ->icon('heroicon-o-user-circle')
                    ->group('الأمان والنسخ الاحتياطي')
                    ->sort(1),
            ])
            ->font('Segoe UI, Tahoma, Cairo, sans-serif')
            ->colors([
                'primary' => Color::Emerald,
                'secondary' => Color::Slate,
                'success' => Color::Green,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->breadcrumbs(true)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '
                <style>
                    /* Arabic RTL typography and alignment fixes */
                    html[dir="rtl"], body[dir="rtl"] {
                        direction: rtl !important;
                        text-align: right !important;
                    }
                    [dir="rtl"] .fi-wi-stats-overview-stat {
                        direction: rtl !important;
                        text-align: right !important;
                    }
                    [dir="rtl"] .fi-wi-stats-overview-stat-value {
                        direction: ltr !important;
                        unicode-bidi: isolate !important;
                        text-align: right !important;
                        font-variant-numeric: tabular-nums;
                    }
                    /* Ensure amounts and monetary stats display strictly Left-to-Right (LTR) */
                    .montant-ltr,
                    [dir="ltr"],
                    .currency-ltr,
                    .fi-ta-cell .montant-ltr,
                    .fi-ta-cell[data-col*="amount"] .fi-ta-text-item,
                    .fi-ta-cell[data-col*="income"] .fi-ta-text-item,
                    .fi-ta-cell[data-col*="price"] .fi-ta-text-item,
                    .fi-ta-cell[data-col*="rent"] .fi-ta-text-item {
                        direction: ltr !important;
                        unicode-bidi: isolate !important;
                        display: inline-block;
                        text-align: right;
                        white-space: nowrap;
                    }
                    [dir="rtl"] .fi-wi-stats-overview-stat-description {
                        direction: rtl !important;
                        text-align: right !important;
                    }
                    [dir="rtl"] .fi-ta-table {
                        direction: rtl !important;
                        text-align: right !important;
                    }
                    [dir="rtl"] .fi-ta-cell {
                        direction: rtl !important;
                        text-align: right !important;
                    }
                    [dir="rtl"] .fi-ta-header-cell {
                        direction: rtl !important;
                        text-align: right !important;
                    }
                    [dir="rtl"] .fi-ta-header-cell-label {
                        text-align: right !important;
                        justify-content: flex-start !important;
                    }
                    [dir="rtl"] .fi-ta-header-cell-sort-icon {
                        margin-right: 0.5rem;
                        margin-left: 0;
                    }
                </style>
                '
            )
            ->navigationGroups([
                \Filament\Navigation\NavigationGroup::make('التقارير والمتابعة العامة')
                    ->icon('heroicon-o-chart-pie'),
                \Filament\Navigation\NavigationGroup::make('إدارة المداخيل والتبرعات')
                    ->icon('heroicon-o-gift'),
                \Filament\Navigation\NavigationGroup::make('إدارة النفقات والمصاريف')
                    ->icon('heroicon-o-arrow-trending-down'),
                \Filament\Navigation\NavigationGroup::make('إدارة المستفيدين والعائلات')
                    ->icon('heroicon-o-user-group'),
                \Filament\Navigation\NavigationGroup::make('إدارة الكفلاء والكفالات')
                    ->icon('heroicon-o-heart'),
                \Filament\Navigation\NavigationGroup::make('الأمان والنسخ الاحتياطي')
                    ->icon('heroicon-o-shield-check'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                StatsOverviewWidget::class,
                LatestOrphansWidget::class,
                LatestDonationsWidget::class,
            ])
            ->middleware([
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
            ]);
    }
}
