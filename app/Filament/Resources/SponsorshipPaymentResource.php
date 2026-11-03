<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SponsorshipPaymentResource\Pages;
use App\Helpers\Currency;
use App\Models\Setting;
use App\Models\Sponsorship;
use App\Models\SponsorshipPayment;
use App\Services\PdfService;
use App\Services\ReferenceNumberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\Auth;

class SponsorshipPaymentResource extends Resource
{
    protected static ?string $model = SponsorshipPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'مدفوعات الكفالات';

    protected static ?string $modelLabel = 'وصل سداد كفالة';

    protected static ?string $pluralModelLabel = 'سجل سداد الكفالات';

    protected static ?string $navigationGroup = 'إدارة الكفلاء والكفالات';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('sponsorship_payments', 'sponsorships');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('تفاصيل السداد والوصل')
                    ->schema([
                        Forms\Components\TextInput::make('payment_code')
                            ->label('رمز العملية')
                            ->default(fn () => ReferenceNumberService::next('PAY', 'sponsorship_payments', 'payment_code'))
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('receipt_number')
                            ->label('رقم وصل القبض الرسمي')
                            ->default(fn () => ReferenceNumberService::sponsorshipReceipt())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('sponsorship_id')
                            ->label('عقد الكفالة')
                            ->options(fn () => Sponsorship::with(['sponsor', 'orphan'])->where('status', 'active')->get()->mapWithKeys(function ($s) {
                                return [$s->id => "عقد {$s->sponsorship_code}: {$s->sponsor->name} -> {$s->orphan->full_name} ({$s->formatted_amount})"];
                            }))
                            ->searchable()
                            ->required(),

                        Forms\Components\DatePicker::make('payment_date')
                            ->label('تاريخ الدفع')
                            ->default(now())
                            ->required(),

                        Forms\Components\TextInput::make('amount_dzd')
                            ->label('المبلغ المسدد (دج)')
                            ->numeric()
                            ->required()
                            ->default(5000),

                        Forms\Components\Select::make('payment_method')
                            ->label('طريقة الدفع')
                            ->options([
                                'نقداً' => 'نقداً بمقر الجمعية',
                                'تحويل بنكي' => 'تحويل بنكي / شيك بنكي',
                                'صك بريدي' => 'حساب بريدي جاري (CCP)',
                            ])
                            ->default('نقداً')
                            ->required(),

                        Forms\Components\TextInput::make('transaction_reference')
                            ->label('رقم المعاملة البنكية / الصك')
                            ->placeholder('إن وُجد'),

                        Forms\Components\Select::make('status')
                            ->label('حالة السند')
                            ->options([
                                'confirmed' => 'مؤكد ومقبوض',
                                'cancelled' => 'ملغى',
                                'reversed' => 'معكوس / مسترد',
                            ])
                            ->default('confirmed')
                            ->required(),

                        Forms\Components\TextInput::make('cancellation_reason')
                            ->label('سبب الإلغاء أو التصحيح')
                            ->visible(fn (Forms\Get $get) => in_array($get('status'), ['cancelled', 'reversed'])),
                    ])->columns(3),

                Forms\Components\Section::make('ملاحظات والتدقيق')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات الوصل')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('receipt_number')
                    ->label('رقم الوصل')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('sponsorship.sponsor.name')
                    ->label('الكفيل')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('sponsorship.orphan.full_name')
                    ->label('اليتيم المكفول')
                    ->searchable(),

                Tables\Columns\TextColumn::make('payment_date')
                    ->label('تاريخ الدفع')
                    ->date('Y-m-d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('formatted_amount')
                    ->label('المبلغ المسدد (دج)')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'montant-ltr'])
                    ->sortable(['amount'])
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('طريقة الدفع')
                    ->badge(),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'confirmed' => 'مؤكد',
                        'cancelled' => 'ملغى',
                        'reversed' => 'معكوس',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'confirmed' => 'success',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة السند')
                    ->options([
                        'confirmed' => 'مؤكد',
                        'cancelled' => 'ملغى',
                        'reversed' => 'معكوس',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),

                Action::make('print_receipt')
                    ->label('طباعة الوصل')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->action(function (SponsorshipPayment $record) {
                        $service = new PdfService();
                        $sponsorName = $record->sponsorship && $record->sponsorship->sponsor ? $record->sponsorship->sponsor->display_name : 'غير محدد';
                        $orphanName = $record->sponsorship && $record->sponsorship->orphan ? $record->sponsorship->orphan->full_name : 'غير محدد';
                        $tafqeet = Currency::tafqeet($record->amount);

                        $html = "
                            <div style='font-family: dejavusans; direction: rtl; text-align: right; padding: 25px; border: 2px dashed #047857; margin: 10px;'>
                                <div style='text-align: center; border-bottom: 2px solid #047857; padding-bottom: 12px; margin-bottom: 20px;'>
                                    <h2 style='color: #047857; margin: 0;'>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
                                    <h3 style='color: #1f2937; margin: 5px 0;'>جمعية كافل اليتيم الخيرية</h3>
                                    <p style='color: #6b7280; font-size: 12px; margin: 0;'>وصل قبض سداد كفالة يتيم رسمي</p>
                                </div>
                                <div style='display:flex; justify-content:space-between; margin-bottom: 15px;'>
                                    <span style='float:right;'><strong>رقم الوصل:</strong> {$record->receipt_number}</span>
                                    <span style='float:left;'><strong>تاريخ القبض:</strong> {$record->payment_date->format('Y-m-d')}</span>
                                </div>
                                <table style='width: 100%; border-collapse: collapse; margin-top: 20px;' border='1' cellpadding='8'>
                                    <tr><th style='background-color: #f9fafb; text-align: right; width: 30%;'>استلمنا من الكفيل(ة)</th><td><strong>{$sponsorName}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>لصالح اليتيم المكفول</th><td><strong>{$orphanName}</strong> (رمز العقد: {$record->sponsorship->sponsorship_code})</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>المبلغ بالأرقام</th><td><span style='font-size:16px; color:#047857;' dir='ltr'><strong>{$record->formatted_amount}</strong></span></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>المبلغ بالحروف</th><td><strong>{$tafqeet}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>طريقة الدفع والمرجع</th><td>{$record->payment_method} " . ($record->transaction_reference ? "({$record->transaction_reference})" : '') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>ملاحظات</th><td>{$record->notes}</td></tr>
                                </table>
                                <div style='margin-top: 40px; display:flex; justify-content:space-between;'>
                                    <div style='float:right; width:45%; text-align:center;'>
                                        <p>توقيع المسدد</p>
                                    </div>
                                    <div style='float:left; width:45%; text-align:center;'>
                                        <p><strong>أمين مال الجمعية / الخاتم</strong></p>
                                    </div>
                                </div>
                            </div>
                        ";
                        $pdf = $service->generateArabicPdf($html, 'وصل_' . $record->receipt_number);

                        return response()->streamDownload(
                            fn () => print($pdf),
                            "receipt_{$record->receipt_number}.pdf",
                            ['Content-Type' => 'application/pdf']
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSponsorshipPayments::route('/'),
            'create' => Pages\CreateSponsorshipPayment::route('/create'),
            'edit' => Pages\EditSponsorshipPayment::route('/{record}/edit'),
        ];
    }
}
