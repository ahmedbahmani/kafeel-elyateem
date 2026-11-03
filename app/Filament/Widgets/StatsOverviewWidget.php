<?php

namespace App\Filament\Widgets;

use App\Models\Family;
use App\Models\Orphan;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Services\FinancialService;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $stats = [];

        if (Setting::isMenuEnabled('orphans', 'beneficiaries')) {
            $stats[] = Stat::make('إجمالي الأيتام المسجلين', Orphan::count())
                ->description(Orphan::where('is_sponsored', true)->count() . ' مكفول حالياً')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary');
        }

        if (Setting::isMenuEnabled('families', 'beneficiaries')) {
            $stats[] = Stat::make('إجمالي العائلات المستفيدة', Family::count())
                ->description(Family::where('living_condition', 'very_poor')->count() . ' عائلة بحاجة قصوى')
                ->descriptionIcon('heroicon-m-home')
                ->color('warning');
        }

        if (Setting::isMenuEnabled('sponsors', 'sponsorships')) {
            $stats[] = Stat::make('الكفلاء النشطين', Sponsor::where('status', 'active')->count())
                ->description(Sponsorship::where('status', 'active')->count() . ' عقد كفالة ساري')
                ->descriptionIcon('heroicon-m-heart')
                ->color('success');
        }

        $showRevenues = Setting::isMenuEnabled('donations', 'donations') || Setting::isMenuEnabled('sponsorship_payments', 'sponsorships');
        $showExpenses = Setting::isMenuEnabled('expenses', 'expenses');
        $showBalance = Setting::isMenuEnabled('financial_overview', 'reports') || ($showRevenues && $showExpenses);

        if ($showRevenues || $showExpenses || $showBalance) {
            $financials = FinancialService::getSummary(Carbon::now()->startOfYear(), Carbon::now()->endOfYear());

            if ($showRevenues) {
                $stats[] = Stat::make('المقبوضات الإجمالية (هذا العام)', $financials['total_received_formatted'])
                    ->description('تبرعات + كفالات')
                    ->descriptionIcon('heroicon-m-arrow-trending-up')
                    ->color('success');
            }

            if ($showExpenses) {
                $stats[] = Stat::make('المصاريف والنفقات (هذا العام)', $financials['expenses_formatted'])
                    ->description('مساعدات ونفقات تسيير')
                    ->descriptionIcon('heroicon-m-arrow-trending-down')
                    ->color('danger');
            }

            if ($showBalance) {
                $stats[] = Stat::make('الرصيد المالي المتاح الفعلي', $financials['net_balance_formatted'])
                    ->description('السيولة النقدية والبنكية الصافية')
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->color($financials['net_balance'] >= 0 ? 'success' : 'danger');
            }
        }

        return $stats;
    }
}
