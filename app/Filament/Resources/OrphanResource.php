<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrphanResource\Pages;
use App\Models\Orphan;
use App\Services\PdfService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrphanResource extends Resource
{
    protected static ?string $model = Orphan::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'سجل الأيتام';

    protected static ?string $modelLabel = 'يتيم';

    protected static ?string $pluralModelLabel = 'قائمة الأيتام';

    protected static ?string $navigationGroup = 'إدارة المستفيدين';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('المعلومات الأساسية')
                    ->description('البيانات الشخصية والتعريفية لليتيم')
                    ->schema([
                        Forms\Components\TextInput::make('reference_number')
                            ->label('الرقم المرجعي')
                            ->default(fn () => 'ORPH-' . date('Y') . '-' . str_pad((string) (Orphan::count() + 1), 4, '0', STR_PAD_LEFT))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Forms\Components\TextInput::make('first_name')
                            ->label('الاسم الشخصي')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\TextInput::make('last_name')
                            ->label('اللقب العائلي')
                            ->required()
                            ->maxLength(100),

                        Forms\Components\Select::make('gender')
                            ->label('الجنس')
                            ->options([
                                'male' => 'ذكر',
                                'female' => 'أنثى',
                            ])
                            ->default('male')
                            ->required(),

                        Forms\Components\DatePicker::make('birth_date')
                            ->label('تاريخ الميلاد')
                            ->required()
                            ->maxDate(now()),

                        Forms\Components\Select::make('status')
                            ->label('حالة الملف')
                            ->options([
                                'active' => 'نشط ومستفيد',
                                'inactive' => 'موقف مؤقتاً',
                                'archived' => 'مؤرشف',
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('الوضع الدراسي والصحي')
                    ->schema([
                        Forms\Components\TextInput::make('academic_level')
                            ->label('المستوى الدراسي')
                            ->placeholder('مثال: السنة الثالثة متوسط')
                            ->maxLength(100),

                        Forms\Components\TextInput::make('health_status')
                            ->label('الحالة الصحية')
                            ->placeholder('سليم، مرض مزمن، إعاقة...')
                            ->maxLength(255),

                        Forms\Components\Toggle::make('is_sponsored')
                            ->label('مستفيد من كفالة حالياً')
                            ->helperText('يتم تفعيلها تلقائياً عند ربط اليتيم باتفاقية كفالة نشطة')
                            ->default(false),
                    ])->columns(3),

                Forms\Components\Section::make('ملاحظات المتابعة والتقييم الاجتماعي')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات إضافية')
                            ->rows(3)
                            ->placeholder('أي تفاصيل حول الوضع المعيشي، الاحتياجات الخاصة...')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference_number')
                    ->label('الرقم المرجعي')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->copyMessage('تم نسخ الرقم المرجعي'),

                Tables\Columns\TextColumn::make('full_name')
                    ->label('الاسم واللقب')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('gender')
                    ->label('الجنس')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'male' => 'ذكر',
                        'female' => 'أنثى',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'male' => 'info',
                        'female' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('birth_date')
                    ->label('تاريخ الميلاد')
                    ->date('Y-m-d')
                    ->description(fn (Orphan $record): string => $record->age ? "{$record->age} سنة" : '')
                    ->sortable(),

                Tables\Columns\TextColumn::make('academic_level')
                    ->label('المستوى الدراسي')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_sponsored')
                    ->label('مكفول')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'نشط',
                        'inactive' => 'موقف',
                        'archived' => 'مؤرشف',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        'archived' => 'gray',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('gender')
                    ->label('تصفية حسب الجنس')
                    ->options([
                        'male' => 'ذكور',
                        'female' => 'إناث',
                    ]),

                Tables\Filters\TernaryFilter::make('is_sponsored')
                    ->label('حالة الكفالة')
                    ->placeholder('الكل')
                    ->trueLabel('المكفولين فقط')
                    ->falseLabel('غير المكفولين'),

                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الملف')
                    ->options([
                        'active' => 'نشط',
                        'inactive' => 'موقف',
                        'archived' => 'مؤرشف',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),
                
                Action::make('print_card')
                    ->label('طباعة البطاقة')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->action(function (Orphan $record) {
                        $service = new PdfService();
                        $html = "
                            <div style='font-family: dejavusans; direction: rtl; text-align: right; padding: 20px;'>
                                <div style='text-align: center; border-bottom: 2px solid #047857; padding-bottom: 15px; margin-bottom: 20px;'>
                                    <h2 style='color: #047857; margin: 0;'>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
                                    <h3 style='color: #1f2937; margin: 5px 0;'>جمعية كافل اليتيم الخيرية</h3>
                                    <p style='color: #6b7280; font-size: 12px; margin: 0;'>نظام التسيير الداخلي - بطاقة يتيم رسمية</p>
                                </div>
                                <table style='width: 100%; border-collapse: collapse; margin-top: 15px;' border='1' cellpadding='8'>
                                    <tr><th style='background-color: #f9fafb; text-align: right; width: 30%;'>الرقم المرجعي</th><td>{$record->reference_number}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>الاسم الكامل</th><td>{$record->full_name}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>الجنس</th><td>" . ($record->gender === 'male' ? 'ذكر' : 'أنثى') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>تاريخ الميلاد</th><td>{$record->birth_date->format('Y-m-d')} ({$record->age} سنة)</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>المستوى الدراسي</th><td>{$record->academic_level}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>الحالة الصحية</th><td>{$record->health_status}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>حالة الكفالة</th><td>" . ($record->is_sponsored ? 'مكفول' : 'غير مكفول حالياً') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>ملاحظات</th><td>{$record->notes}</td></tr>
                                </table>
                                <div style='margin-top: 40px; text-align: left;'>
                                    <p>حرر بالجزائر في: " . date('Y-m-d') . "</p>
                                    <p><strong>إدارة جمعية كافل اليتيم</strong></p>
                                </div>
                            </div>
                        ";
                        $pdf = $service->generateArabicPdf($html, 'بطاقة_' . $record->reference_number);
                        
                        return response()->streamDownload(
                            fn () => print($pdf),
                            "orphan_{$record->reference_number}.pdf",
                            ['Content-Type' => 'application/pdf']
                        );
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrphans::route('/'),
            'create' => Pages\CreateOrphan::route('/create'),
            'edit' => Pages\EditOrphan::route('/{record}/edit'),
        ];
    }
}
