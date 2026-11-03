<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExpenseResource\Pages;
use App\Helpers\Currency;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Family;
use App\Models\Orphan;
use App\Models\Setting;
use App\Services\PdfService;
use App\Services\ReferenceNumberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-trending-down';

    protected static ?string $navigationLabel = 'سجل المصاريف والنفقات';

    protected static ?string $modelLabel = 'مصروف / سند صرف';

    protected static ?string $pluralModelLabel = 'سجل المصاريف';

    protected static ?string $navigationGroup = 'إدارة النفقات والمصاريف';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('expenses', 'expenses');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معلومات السند والمبلغ')
                    ->schema([
                        Forms\Components\TextInput::make('expense_code')
                            ->label('رمز السند')
                            ->default(fn () => ReferenceNumberService::expenseCode())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('category_id')
                            ->label('باب النفقة')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\TextInput::make('payee_name')
                            ->label('اسم المستفيد / المورد / الجهة المقبوض لها')
                            ->required(),

                        Forms\Components\TextInput::make('voucher_or_invoice_ref')
                            ->label('رقم الفاتورة أو الوصل المرفق')
                            ->placeholder('إن وُجد'),

                        Forms\Components\TextInput::make('amount_dzd')
                            ->label('المبلغ المصروف (دج)')
                            ->numeric()
                            ->required()
                            ->default(1000),

                        Forms\Components\DatePicker::make('expense_date')
                            ->label('تاريخ الصرف')
                            ->default(now())
                            ->required(),

                        Forms\Components\Select::make('payment_method')
                            ->label('طريقة الصرف')
                            ->options([
                                'نقداً' => 'نقداً من الصندوق',
                                'صك بريدي' => 'صك بريدي / حوالة بريدية',
                                'تحويل بنكي' => 'تحويل بنكي / صك بنكي',
                            ])
                            ->default('نقداً')
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->label('حالة السند')
                            ->options([
                                'confirmed' => 'مؤكد ومصروف',
                                'cancelled' => 'ملغى',
                                'reversed' => 'معكوس / مسترد',
                            ])
                            ->default('confirmed')
                            ->required(),
                    ])->columns(4),

                Forms\Components\Section::make('الربط بالمستفيدين (اختياري)')
                    ->description('يُملأ في حال كان هذا المصروف موجهاً مباشرة ليتيم أو عائلة بعينها')
                    ->schema([
                        Forms\Components\Select::make('orphan_id')
                            ->label('اليتيم المستفيد')
                            ->options(fn () => Orphan::all()->mapWithKeys(fn ($o) => [$o->id => "{$o->full_name} ({$o->reference_number})"]))
                            ->searchable(),

                        Forms\Components\Select::make('family_id')
                            ->label('العائلة المستفيدة')
                            ->options(fn () => Family::all()->mapWithKeys(fn ($f) => [$f->id => "{$f->name} ({$f->family_code})"]))
                            ->searchable(),
                    ])->columns(2),

                Forms\Components\Section::make('المستندات الداعمة وسندات الصرف')
                    ->schema([
                        Forms\Components\FileUpload::make('attachment_file')
                            ->label('تحميل الفاتورة أو وصل الدفع (صور، PDF، Word)')
                            ->disk('local')
                            ->directory('documents')
                            ->visibility('private')
                            ->preserveFilenames()
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                                'image/gif',
                                'image/bmp',
                            ])
                            ->maxSize(25600)
                            ->dehydrated(false)
                            ->helperText('يمكنك إرفاق الفاتورة أو الوصل مباشرة هنا عند التسجيل، أو إدارتها من جدول الوثائق المرفقة أسفل الصفحة'),
                    ]),

                Forms\Components\Section::make('ملاحظات والتدقيق')
                    ->schema([
                        Forms\Components\TextInput::make('cancellation_reason')
                            ->label('سبب الإلغاء أو التصحيح')
                            ->visible(fn (Forms\Get $get) => in_array($get('status'), ['cancelled', 'reversed'])),

                        Forms\Components\Textarea::make('notes')
                            ->label('بيان وتفاصيل المصروف')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('expense_code')
                    ->label('الرمز')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('الباب')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('payee_name')
                    ->label('المستفيد')
                    ->searchable(),

                Tables\Columns\TextColumn::make('formatted_amount')
                    ->label('المبلغ المصروف (دج)')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'montant-ltr'])
                    ->sortable(['amount'])
                    ->color('danger')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('expense_date')
                    ->label('تاريخ الصرف')
                    ->date('Y-m-d')
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('طريقة الصرف')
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
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('باب النفقة')
                    ->relationship('category', 'name'),

                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('طريقة الصرف')
                    ->options([
                        'نقداً' => 'نقداً',
                        'صك بريدي' => 'صك بريدي',
                        'تحويل بنكي' => 'تحويل بنكي',
                    ]),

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

                Action::make('print_voucher')
                    ->label('طباعة سند الصرف')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->action(function (Expense $record) {
                        $service = new PdfService();
                        $categoryName = $record->category ? $record->category->name : 'غير محدد';
                        $tafqeet = Currency::tafqeet($record->amount);

                        $html = "
                            <div style='font-family: dejavusans; direction: rtl; text-align: right; padding: 25px; border: 2px dashed #dc2626; margin: 10px;'>
                                <div style='text-align: center; border-bottom: 2px solid #dc2626; padding-bottom: 12px; margin-bottom: 20px;'>
                                    <h2 style='color: #dc2626; margin: 0;'>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
                                    <h3 style='color: #1f2937; margin: 5px 0;'>جمعية كافل اليتيم الخيرية</h3>
                                    <p style='color: #6b7280; font-size: 12px; margin: 0;'>سند صرف وخروج أموال رسمي</p>
                                </div>
                                <div style='display:flex; justify-content:space-between; margin-bottom: 15px;'>
                                    <span style='float:right;'><strong>رقم السند:</strong> {$record->expense_code}</span>
                                    <span style='float:left;'><strong>تاريخ الصرف:</strong> {$record->expense_date->format('Y-m-d')}</span>
                                </div>
                                <table style='width: 100%; border-collapse: collapse; margin-top: 15px;' border='1' cellpadding='8'>
                                    <tr><th style='background-color: #f9fafb; text-align: right; width: 30%;'>المصروف له (المستفيد)</th><td><strong>{$record->payee_name}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>باب وحساب النفقة</th><td><strong>{$categoryName}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>المبلغ بالأرقام</th><td><span style='font-size:16px; color:#dc2626;' dir='ltr'><strong>{$record->formatted_amount}</strong></span></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>المبلغ بالحروف</th><td><strong>{$tafqeet}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>طريقة الصرف</th><td>{$record->payment_method} " . ($record->voucher_or_invoice_ref ? "(فاتورة/وصل: {$record->voucher_or_invoice_ref})" : '') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>البيان والملاحظات</th><td>{$record->notes}</td></tr>
                                </table>
                                <div style='margin-top: 50px; display:flex; justify-content:space-between;'>
                                    <div style='float:right; width:30%; text-align:center;'>
                                        <p><strong>توقيع المستلم</strong></p>
                                    </div>
                                    <div style='float:none; display:inline-block; width:35%; text-align:center;'>
                                        <p><strong>أمين مال الجمعية</strong></p>
                                    </div>
                                    <div style='float:left; width:30%; text-align:center;'>
                                        <p><strong>موافقة رئيس الجمعية</strong></p>
                                    </div>
                                </div>
                            </div>
                        ";
                        $pdf = $service->generateArabicPdf($html, 'سند_صرف_' . $record->expense_code);

                        return response()->streamDownload(
                            fn () => print($pdf),
                            "expense_{$record->expense_code}.pdf",
                            ['Content-Type' => 'application/pdf']
                        );
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\RelationManagers\DocumentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'edit' => Pages\EditExpense::route('/{record}/edit'),
        ];
    }
}
