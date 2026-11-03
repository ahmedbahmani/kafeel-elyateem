<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DonationResource\Pages;
use App\Helpers\Currency;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Setting;
use App\Services\PdfService;
use App\Services\ReferenceNumberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class DonationResource extends Resource
{
    protected static ?string $model = Donation::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    protected static ?string $navigationLabel = 'سجل التبرعات والوصولات';

    protected static ?string $modelLabel = 'تبرع / وصل قبض';

    protected static ?string $pluralModelLabel = 'سجل التبرعات';

    protected static ?string $navigationGroup = 'إدارة المداخيل والتبرعات';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('donations', 'donations');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معلومات الوصل والمتبرع')
                    ->schema([
                        Forms\Components\TextInput::make('donation_code')
                            ->label('رمز التبرع')
                            ->default(fn () => ReferenceNumberService::donationCode())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('receipt_number')
                            ->label('رقم وصل القبض الرسمي')
                            ->default(fn () => ReferenceNumberService::donationReceipt())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('donor_id')
                            ->label('المتبرع')
                            ->relationship('donor', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('donor_code')
                                    ->label('رمز المتبرع')
                                    ->default(fn () => ReferenceNumberService::donorCode())
                                    ->required(),
                                Forms\Components\TextInput::make('name')
                                    ->label('اسم المتبرع')
                                    ->default('فاعل خير')
                                    ->required(),
                                Forms\Components\TextInput::make('phone')
                                    ->label('الهاتف'),
                            ]),

                        Forms\Components\DatePicker::make('donation_date')
                            ->label('تاريخ الاستلام')
                            ->default(now())
                            ->required(),

                        Forms\Components\Select::make('donation_type')
                            ->label('طبيعة التبرع')
                            ->options([
                                'cash' => 'تبرع نقدي (espèces)',
                                'bank_transfer' => 'تحويل بنكي / صك بنكي',
                                'postal_check' => 'حساب جاري بريدي (CCP)',
                                'in_kind' => 'تبرع عيني (مواد غذائية، ألبسة، لوازم...)',
                            ])
                            ->default('cash')
                            ->reactive()
                            ->required(),

                        Forms\Components\Select::make('fund_type')
                            ->label('نوع الصندوق')
                            ->options([
                                'unrestricted' => 'غير مقيد (عام لصالح أنشطة الجمعية)',
                                'restricted' => 'مقيد (مخصص لغرض محدد)',
                            ])
                            ->default('unrestricted')
                            ->required(),

                        Forms\Components\Select::make('purpose_category')
                            ->label('وجهة ومجال التبرع')
                            ->options([
                                'عام' => 'عام / غير مخصص',
                                'كفالة أيتام' => 'كفالة أيتام عامة',
                                'قفة رمضان' => 'قفة ومساعدات رمضان',
                                'كسوة العيد' => 'كسوة عيد الفطر / عيد الأضحى',
                                'الحقيبة المدرسية' => 'الأدوات والمحافظ المدرسية',
                                'أضاحي العيد' => 'أضاحي العيد ولحوم الصدقة',
                                'مساعدات علاجية' => 'أدوية، علاج وفحوصات طبية',
                                'ترميم سكنات' => 'إصلاح وترميم منازل الأيتام',
                            ])
                            ->default('عام')
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('حالة السند')
                            ->options([
                                'confirmed' => 'مؤكد ومقبوض',
                                'cancelled' => 'ملغى',
                                'reversed' => 'معكوس / مسترد',
                            ])
                            ->default('confirmed')
                            ->required(),
                    ])->columns(4),

                Forms\Components\Section::make('المبالغ النقدية وطريقة الدفع')
                    ->visible(fn (Forms\Get $get) => $get('donation_type') !== 'in_kind')
                    ->schema([
                        Forms\Components\TextInput::make('amount_dzd')
                            ->label('المبلغ المستلم (دج)')
                            ->numeric()
                            ->required(fn (Forms\Get $get) => $get('donation_type') !== 'in_kind')
                            ->default(2000),

                        Forms\Components\TextInput::make('bank_reference')
                            ->label('رقم الحوالة أو الشيك (إن وُجد)'),
                    ])->columns(2),

                Forms\Components\Section::make('تفاصيل التبرع العيني')
                    ->visible(fn (Forms\Get $get) => $get('donation_type') === 'in_kind')
                    ->schema([
                        Forms\Components\TextInput::make('in_kind_description')
                            ->label('وصف المواد المتبرع بها')
                            ->placeholder('مثال: طرود غذائية، بطانيات، ألبسة شتوية...')
                            ->required(fn (Forms\Get $get) => $get('donation_type') === 'in_kind'),

                        Forms\Components\TextInput::make('in_kind_quantity')
                            ->label('الكمية')
                            ->numeric()
                            ->default(1),

                        Forms\Components\TextInput::make('in_kind_unit')
                            ->label('وحدة القياس')
                            ->placeholder('علبة، طرد، كغ، قطعة...'),

                        Forms\Components\TextInput::make('in_kind_estimated_value_dzd')
                            ->label('القيمة التقديرية بالدينار الجزائري')
                            ->numeric()
                            ->default(0),
                    ])->columns(4),

                Forms\Components\Section::make('ملاحظات والتدقيق')
                    ->schema([
                        Forms\Components\TextInput::make('cancellation_reason')
                            ->label('سبب الإلغاء أو التصحيح')
                            ->visible(fn (Forms\Get $get) => in_array($get('status'), ['cancelled', 'reversed'])),

                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات إضافية')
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

                Tables\Columns\TextColumn::make('donor.name')
                    ->label('المتبرع')
                    ->default('فاعل خير')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('donation_type')
                    ->label('النوع')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'cash' => 'نقدي',
                        'bank_transfer' => 'تحويل بنكي',
                        'postal_check' => 'صك بريدي',
                        'in_kind' => 'عيني',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state) => $state === 'in_kind' ? 'warning' : 'success'),

                Tables\Columns\TextColumn::make('formatted_amount')
                    ->label('المبلغ / الكمية (دج)')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'montant-ltr'])
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('purpose_category')
                    ->label('المجال')
                    ->badge(),

                Tables\Columns\TextColumn::make('donation_date')
                    ->label('تاريخ التبرع')
                    ->date('Y-m-d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('fund_type')
                    ->label('الصندوق')
                    ->formatStateUsing(fn (string $state) => $state === 'restricted' ? 'مقيد' : 'عام')
                    ->badge()
                    ->color(fn (string $state) => $state === 'restricted' ? 'warning' : 'info'),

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
                Tables\Filters\SelectFilter::make('donation_type')
                    ->label('نوع التبرع')
                    ->options([
                        'cash' => 'نقدي',
                        'bank_transfer' => 'تحويل بنكي',
                        'postal_check' => 'صك بريدي',
                        'in_kind' => 'عيني',
                    ]),

                Tables\Filters\SelectFilter::make('fund_type')
                    ->label('نوع الصندوق')
                    ->options([
                        'unrestricted' => 'غير مقيد (عام)',
                        'restricted' => 'مقيد',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الوصل')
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
                    ->action(function (Donation $record) {
                        $service = new PdfService();
                        $donorName = $record->donor ? $record->donor->name : 'فاعل خير';
                        $amountRow = $record->donation_type === 'in_kind'
                            ? "<tr><th style='background-color: #f9fafb; text-align: right;'>المواد المتبرع بها</th><td><strong>{$record->in_kind_description}</strong> (الكمية: {$record->in_kind_quantity} {$record->in_kind_unit}) - القيمة المقدرة: <span dir='ltr'>" . Currency::format($record->in_kind_estimated_value) . "</span></td></tr>"
                            : "<tr><th style='background-color: #f9fafb; text-align: right;'>المبلغ بالأرقام</th><td><span style='font-size:16px; color:#047857;' dir='ltr'><strong>" . Currency::format($record->amount) . "</strong></span></td></tr>
                               <tr><th style='background-color: #f9fafb; text-align: right;'>المبلغ بالحروف</th><td><strong>" . Currency::tafqeet($record->amount) . "</strong></td></tr>";

                        $html = "
                            <div style='font-family: dejavusans; direction: rtl; text-align: right; padding: 25px; border: 2px dashed #047857; margin: 10px;'>
                                <div style='text-align: center; border-bottom: 2px solid #047857; padding-bottom: 12px; margin-bottom: 20px;'>
                                    <h2 style='color: #047857; margin: 0;'>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
                                    <h3 style='color: #1f2937; margin: 5px 0;'>جمعية كافل اليتيم الخيرية</h3>
                                    <p style='color: #6b7280; font-size: 12px; margin: 0;'>وصل استلام تبرع رسمي</p>
                                </div>
                                <div style='display:flex; justify-content:space-between; margin-bottom: 15px;'>
                                    <span style='float:right;'><strong>رقم الوصل:</strong> {$record->receipt_number}</span>
                                    <span style='float:left;'><strong>تاريخ الاستلام:</strong> {$record->donation_date->format('Y-m-d')}</span>
                                </div>
                                <table style='width: 100%; border-collapse: collapse; margin-top: 15px;' border='1' cellpadding='8'>
                                    <tr><th style='background-color: #f9fafb; text-align: right; width: 30%;'>المتبرع الكريم</th><td><strong>{$donorName}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>وجهة التبرع ومجاله</th><td><strong>{$record->purpose_category}</strong> (" . ($record->fund_type === 'restricted' ? 'صندوق مقيد' : 'صندوق عام') . ")</td></tr>
                                    {$amountRow}
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>طريقة القبض</th><td>{$record->payment_method} " . ($record->bank_reference ? "({$record->bank_reference})" : '') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>ملاحظات</th><td>{$record->notes}</td></tr>
                                </table>
                                <p style='font-size:12px; color:#4b5563; margin-top:20px; text-align:center;'>
                                    «مَّثَلُ الَّذِينَ يُنفِقُونَ أَمْوَالَهُمْ فِي سَبِيلِ اللَّهِ كَمَثَلِ حَبَّةٍ أَنبَتَتْ سَبْعَ سَنَابِلَ فِي كُلِّ سُنبُلَةٍ مِّائَةُ حَبَّةٍ» — بارك الله لكم في مالكم وأهليكم.
                                </p>
                                <div style='margin-top: 40px; display:flex; justify-content:space-between;'>
                                    <div style='float:right; width:45%; text-align:center;'>
                                        <p>توقيع المتبرع (اختياري)</p>
                                    </div>
                                    <div style='float:left; width:45%; text-align:center;'>
                                        <p><strong>أمين مال الجمعية / الخاتم</strong></p>
                                    </div>
                                </div>
                            </div>
                        ";
                        $pdf = $service->generateArabicPdf($html, 'وصل_تبرع_' . $record->receipt_number);

                        return response()->streamDownload(
                            fn () => print($pdf),
                            "donation_{$record->receipt_number}.pdf",
                            ['Content-Type' => 'application/pdf']
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDonations::route('/'),
            'create' => Pages\CreateDonation::route('/create'),
            'edit' => Pages\EditDonation::route('/{record}/edit'),
        ];
    }
}
