<?php

namespace App\Filament\Pages;

use App\Helpers\Currency;
use App\Models\Setting;
use App\Services\FinancialService;
use App\Services\PdfService;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Actions\Action;

class FinancialOverviewPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?string $navigationLabel = 'الملخص المالي والتحليل';

    protected static ?string $title = 'الملخص المالي وميزان العمليات';

    protected static ?string $navigationGroup = 'التقارير والمتابعة العامة';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('financial_overview', 'reports');
    }

    protected static string $view = 'filament.pages.financial-overview-page';

    public ?string $start_date = null;
    public ?string $end_date = null;

    public function mount(): void
    {
        $this->start_date = Carbon::now()->startOfYear()->toDateString();
        $this->end_date = Carbon::now()->endOfYear()->toDateString();
    }

    public function getSummaryProperty(): array
    {
        $start = $this->start_date ? Carbon::parse($this->start_date) : null;
        $end = $this->end_date ? Carbon::parse($this->end_date) : null;

        return FinancialService::getSummary($start, $end);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print_financial_report')
                ->label('طباعة التقرير المالي الرسمي (PDF)')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->action(function () {
                    $service = new PdfService();
                    $summary = $this->getSummaryProperty();
                    $startStr = $this->start_date ?: 'البداية';
                    $endStr = $this->end_date ?: 'اليوم';

                    $html = "
                        <div style='font-family: dejavusans; direction: rtl; text-align: right; padding: 25px;'>
                            <div style='text-align: center; border-bottom: 2px solid #047857; padding-bottom: 12px; margin-bottom: 20px;'>
                                <h2 style='color: #047857; margin: 0;'>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
                                <h3 style='color: #1f2937; margin: 5px 0;'>جمعية كافل اليتيم الخيرية</h3>
                                <p style='color: #6b7280; font-size: 12px; margin: 0;'>التقرير المالي الدوري وميزان المقبوضات والنفقات</p>
                            </div>
                            <h4 style='text-align:center; background:#f3f4f6; padding:8px;'>الفترة المحددة: من {$startStr} إلى {$endStr}</h4>
                            
                            <table style='width: 100%; border-collapse: collapse; margin-top: 20px;' border='1' cellpadding='8'>
                                <thead>
                                    <tr style='background-color: #047857; color: white;'>
                                        <th style='text-align: right;'>البند المالي</th>
                                        <th style='text-align: right;'>المبلغ بالدينار الجزائري (دج)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>إجمالي التبرعات النقدية والبنكية المستلمة</strong></td>
                                        <td style='text-align: right; color:#047857;'><span dir='ltr'><strong>{$summary['donations_formatted']}</strong></span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>إجمالي اشتراكات وسداد الكفالات المقبوضة</strong></td>
                                        <td style='text-align: right; color:#047857;'><span dir='ltr'><strong>{$summary['sponsorship_payments_formatted']}</strong></span></td>
                                    </tr>
                                    <tr style='background-color: #ecfdf5;'>
                                        <td><strong>مجموع المقبوضات المالية الإجمالية</strong></td>
                                        <td style='text-align: right; font-size:15px; color:#065f46;'><span dir='ltr'><strong>{$summary['total_received_formatted']}</strong></span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>مجموع المصاريف والنفقات الصادرة</strong></td>
                                        <td style='text-align: right; color:#dc2626;'><span dir='ltr'><strong>{$summary['expenses_formatted']}</strong></span></td>
                                    </tr>
                                    <tr style='background-color: #f8fafc; border-top: 2px solid #0f172a;'>
                                        <td><span style='font-size:16px;'><strong>الرصيد المالي المتاح الفعلي (Net Funds)</strong></span></td>
                                        <td style='text-align: right; font-size:16px; color:#047857;'><span dir='ltr'><strong>{$summary['net_balance_formatted']}</strong></span></td>
                                    </tr>
                                </tbody>
                            </table>

                            <h4 style='margin-top: 30px; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px;'>تفصيل الصناديق والمساعدات العينية:</h4>
                            <table style='width: 100%; border-collapse: collapse; margin-top: 10px;' border='1' cellpadding='6'>
                                <tr>
                                    <th style='background-color: #f9fafb; text-align: right; width: 45%;'>التبرعات غير المقيدة (الصندوق العام)</th>
                                    <td>{$summary['unrestricted_donations_formatted']}</td>
                                </tr>
                                <tr>
                                    <th style='background-color: #f9fafb; text-align: right;'>التبرعات المقيدة لأغراض محددة</th>
                                    <td>{$summary['restricted_donations_formatted']}</td>
                                </tr>
                                <tr>
                                    <th style='background-color: #f9fafb; text-align: right;'>عدد التبرعات العينية المسجلة</th>
                                    <td>{$summary['in_kind_count']} تبرع عيني (القيمة التقديرية: {$summary['in_kind_estimated_formatted']})</td>
                                </tr>
                            </table>

                            <div style='margin-top: 50px; display:flex; justify-content:space-between;'>
                                <div style='float:right; width:45%; text-align:center;'>
                                    <p><strong>أمين مال الجمعية</strong></p>
                                </div>
                                <div style='float:left; width:45%; text-align:center;'>
                                    <p><strong>رئيس الجمعية</strong></p>
                                </div>
                            </div>
                        </div>
                    ";

                    $pdf = $service->generateArabicPdf($html, 'تقرير_مالي_' . date('Ymd'));

                    return response()->streamDownload(
                        fn () => print($pdf),
                        "financial_report_" . date('Y_m_d') . ".pdf",
                        ['Content-Type' => 'application/pdf']
                    );
                }),
        ];
    }
}
