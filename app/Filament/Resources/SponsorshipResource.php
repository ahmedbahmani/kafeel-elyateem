<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SponsorshipResource\Pages;
use App\Models\Orphan;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Models\Sponsorship;
use App\Services\PdfService;
use App\Services\ReferenceNumberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class SponsorshipResource extends Resource
{
    protected static ?string $model = Sponsorship::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'عقود الكفالة';

    protected static ?string $modelLabel = 'عقد كفالة';

    protected static ?string $pluralModelLabel = 'اتفاقيات الكفالة';

    protected static ?string $navigationGroup = 'إدارة الكفلاء والكفالات';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('sponsorships', 'sponsorships');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('أطراف الاتفاقية')
                    ->schema([
                        Forms\Components\TextInput::make('sponsorship_code')
                            ->label('رمز الاتفاقية')
                            ->default(fn () => ReferenceNumberService::sponsorshipCode())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('sponsor_id')
                            ->label('الكفيل')
                            ->relationship('sponsor', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('orphan_id')
                            ->label('اليتيم المكفول')
                            ->options(fn () => Orphan::where('status', 'active')->get()->mapWithKeys(function ($orphan) {
                                return [$orphan->id => "{$orphan->full_name} ({$orphan->reference_number})"];
                            }))
                            ->searchable()
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('حالة العقد')
                            ->options([
                                'active' => 'ساري ومفعل',
                                'paused' => 'معلق مؤقتاً',
                                'completed' => 'مكتمل ومنتهي',
                                'cancelled' => 'ملغى',
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(4),

                Forms\Components\Section::make('الالتزام المالي والمدة')
                    ->schema([
                        Forms\Components\TextInput::make('commitment_amount_dzd')
                            ->label('المبلغ الملتزم به دورياً (دج)')
                            ->numeric()
                            ->required()
                            ->default(5000),

                        Forms\Components\Select::make('frequency')
                            ->label('دورية السداد')
                            ->options([
                                'monthly' => 'شهرياً',
                                'quarterly' => 'كل 3 أشهر (فصلي)',
                                'semi_annual' => 'كل 6 أشهر (سداسي)',
                                'annual' => 'سنوياً',
                            ])
                            ->default('monthly')
                            ->required(),

                        Forms\Components\DatePicker::make('start_date')
                            ->label('تاريخ بداية الكفالة')
                            ->default(now())
                            ->required(),

                        Forms\Components\DatePicker::make('end_date')
                            ->label('تاريخ نهاية الالتزام (إن وُجد)'),
                    ])->columns(4),

                Forms\Components\Section::make('ملاحظات وبنود إضافية')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('شروط أو ملاحظات خاصة بين الكفيل والجمعية')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sponsorship_code')
                    ->label('رمز العقد')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('sponsor.name')
                    ->label('الكفيل')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('orphan.full_name')
                    ->label('اليتيم المكفول')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('formatted_amount')
                    ->label('المبلغ الدوري (دج)')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'montant-ltr'])
                    ->sortable(['commitment_amount']),

                Tables\Columns\TextColumn::make('frequency')
                    ->label('الدورية')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'monthly' => 'شهرياً',
                        'quarterly' => 'فصلياً',
                        'semi_annual' => 'سداسياً',
                        'annual' => 'سنوياً',
                        default => $state,
                    })
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('تاريخ البدء')
                    ->date('Y-m-d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'ساري',
                        'paused' => 'معلق',
                        'completed' => 'مكتمل',
                        'cancelled' => 'ملغى',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'paused' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('frequency')
                    ->label('دورية الدفع')
                    ->options([
                        'monthly' => 'شهرياً',
                        'quarterly' => 'فصلياً',
                        'annual' => 'سنوياً',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة العقد')
                    ->options([
                        'active' => 'ساري',
                        'paused' => 'معلق',
                        'completed' => 'منتهي',
                        'cancelled' => 'ملغى',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),

                Action::make('print_contract')
                    ->label('طباعة العقد')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->action(function (Sponsorship $record) {
                        $service = new PdfService();
                        $sponsorName = $record->sponsor ? $record->sponsor->display_name : 'غير محدد';
                        $orphanName = $record->orphan ? $record->orphan->full_name : 'غير محدد';
                        $html = "
                            <div style='font-family: dejavusans; direction: rtl; text-align: right; padding: 25px;'>
                                <div style='text-align: center; border-bottom: 2px solid #047857; padding-bottom: 12px; margin-bottom: 20px;'>
                                    <h2 style='color: #047857; margin: 0;'>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
                                    <h3 style='color: #1f2937; margin: 5px 0;'>جمعية كافل اليتيم الخيرية</h3>
                                    <p style='color: #6b7280; font-size: 12px; margin: 0;'>اتفاقية كفالة يتيم رسمية</p>
                                </div>
                                <h3 style='text-align:center; background:#f3f4f6; padding:8px;'>عقد كفالة رقم: {$record->sponsorship_code}</h3>
                                <p style='line-height:1.8; font-size:14px;'>
                                    تم الاتفاق والتراضي بين جمعية كافل اليتيم الخيرية من جهة، والسيد(ة) / المؤسسة: <strong>{$sponsorName}</strong> (الكفيل) من جهة أخرى، 
                                    على التكفل باليتيم: <strong>{$orphanName}</strong> برقم مرجعي: <strong>{$record->orphan->reference_number}</strong>.
                                </p>
                                <table style='width: 100%; border-collapse: collapse; margin-top: 15px;' border='1' cellpadding='8'>
                                    <tr><th style='background-color: #f9fafb; text-align: right; width: 35%;'>مبلغ الالتزام الدوري</th><td><span dir='ltr'><strong>{$record->formatted_amount}</strong></span></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>دورية السداد</th><td>{$record->frequency}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>تاريخ سريان الكفالة</th><td>{$record->start_date->format('Y-m-d')}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>تاريخ الانتهاء</th><td>" . ($record->end_date ? $record->end_date->format('Y-m-d') : 'مفتوحة / مستمرة') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>ملاحظات الاتفاقية</th><td>{$record->notes}</td></tr>
                                </table>
                                <div style='margin-top: 50px; display:flex; justify-content:space-between;'>
                                    <div style='float:right; width:45%; text-align:center;'>
                                        <p><strong>توقيع الكفيل</strong></p>
                                    </div>
                                    <div style='float:left; width:45%; text-align:center;'>
                                        <p><strong>ختم وإمضاء رئيس الجمعية</strong></p>
                                    </div>
                                </div>
                            </div>
                        ";
                        $pdf = $service->generateArabicPdf($html, 'عقد_' . $record->sponsorship_code);

                        return response()->streamDownload(
                            fn () => print($pdf),
                            "sponsorship_{$record->sponsorship_code}.pdf",
                            ['Content-Type' => 'application/pdf']
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSponsorships::route('/'),
            'create' => Pages\CreateSponsorship::route('/create'),
            'edit' => Pages\EditSponsorship::route('/{record}/edit'),
        ];
    }
}
