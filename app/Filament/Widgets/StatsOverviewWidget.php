<?php

namespace App\Filament\Widgets;

use App\Models\Family;
use App\Models\Orphan;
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
        $financials = FinancialService::getSummary(Carbon::now()->startOfYear(), Carbon::now()->endOfYear());

        return [
            Stat::make('إجمالي الأيتام المسجلين', Orphan::count())
                ->description(Orphan::where('is_sponsored', true)->count() . ' مكفول حالياً')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary'),

            Stat::make('إجمالي العائلات المستفيدة', Family::count())
                ->description(Family::where('living_condition', 'very_poor')->count() . ' عائلة بحاجة قصوى')
                ->descriptionIcon('heroicon-m-home')
                ->color('warning'),

            Stat::make('الكفلاء النشطين', Sponsor::where('status', 'active')->count())
                ->description(Sponsorship::where('status', 'active')->count() . ' عقد كفالة ساري')
                ->descriptionIcon('heroicon-m-heart')
                ->color('success'),

            Stat::make('المقبوضات الإجمالية (هذا العام)', $financials['total_received_formatted'])
                ->description('تبرعات + كفالات')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make('المصاريف والنفقات (هذا العام)', $financials['expenses_formatted'])
                ->description('مساعدات ونفقات تسيير')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),

            Stat::make('الرصيد المالي المتاح الفعلي', $financials['net_balance_formatted'])
                ->description('السيولة النقدية والبنكية الصافية')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color($financials['net_balance'] >= 0 ? 'success' : 'danger'),
        ];
    }
}
