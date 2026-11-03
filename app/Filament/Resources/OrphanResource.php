<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrphanResource\Pages;
use App\Models\Family;
use App\Models\Guardian;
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

class OrphanResource extends Resource
{
    protected static ?string $model = Orphan::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationLabel = 'سجل الأيتام';

    protected static ?string $modelLabel = 'يتيم';

    protected static ?string $pluralModelLabel = 'قائمة الأيتام';

    protected static ?string $navigationGroup = 'إدارة المستفيدين والعائلات';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('orphans', 'beneficiaries');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('المعلومات العائلية والولي')
                    ->schema([
                        Forms\Components\Select::make('family_id')
                            ->label('العائلة المسجل بها')
                            ->relationship('family', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('family_code')
                                    ->label('رمز العائلة')
                                    ->default(fn () => ReferenceNumberService::familyCode())
                                    ->required(),
                                Forms\Components\TextInput::make('name')
                                    ->label('اسم العائلة')
                                    ->required(),
                                Forms\Components\TextInput::make('address')
                                    ->label('العنوان')
                                    ->required(),
                                Forms\Components\TextInput::make('phone')
                                    ->label('رقم الهاتف'),
                            ]),

                        Forms\Components\Select::make('guardian_id')
                            ->label('الولي القانوني')
                            ->options(function (Forms\Get $get) {
                                $familyId = $get('family_id');
                                if (! $familyId) {
                                    return Guardian::pluck('first_name', 'id');
                                }
                                return Guardian::where('family_id', $familyId)
                                    ->get()
                                    ->pluck('full_name', 'id');
                            })
                            ->searchable(),
                    ])->columns(2),

                Forms\Components\Section::make('البيانات الشخصية لليتيم')
                    ->schema([
                        Forms\Components\TextInput::make('reference_number')
                            ->label('الرقم المرجعي')
                            ->default(fn () => ReferenceNumberService::orphanReference())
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

                        Forms\Components\DatePicker::make('father_death_date')
                            ->label('تاريخ وفاة الأب')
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

                        Forms\Components\Toggle::make('is_sponsored')
                            ->label('مكفول حالياً')
                            ->helperText('يتم تحديثها تلقائياً عند تفعيل عقد كفالة')
                            ->default(false),
                    ])->columns(4),

                Forms\Components\Section::make('المستوى الدراسي والصحي والقياسات')
                    ->schema([
                        Forms\Components\TextInput::make('academic_level')
                            ->label('المستوى الدراسي')
                            ->placeholder('مثال: السنة الأولى متوسط'),

                        Forms\Components\TextInput::make('school_name')
                            ->label('اسم المؤسسة التعليمية'),

                        Forms\Components\TextInput::make('health_status')
                            ->label('الحالة الصحية')
                            ->placeholder('سليم، مرض مزمن...'),

                        Forms\Components\TextInput::make('shoe_size')
                            ->label('مقاس الحذاء')
                            ->placeholder('مثال: 34'),

                        Forms\Components\TextInput::make('clothes_size')
                            ->label('مقاس اللباس')
                            ->placeholder('مثال: 12 سنة أو M'),
                    ])->columns(5),

                Forms\Components\Section::make('المستندات والوثائق المرفقة (اختياري)')
                    ->schema([
                        Forms\Components\FileUpload::make('attachment_file')
                            ->label('تحميل وثيقة أو ملف (شهادة ميلاد، تقرير طبي، صور، PDF، Word)')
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
                            ->helperText('يمكنك إرفاق ملف مباشرة هنا عند التسجيل، أو إدارة كافة الوثائق والشهادات لاحقاً من جدول الوثائق المرفقة أسفل الصفحة'),
                    ]),

                Forms\Components\Section::make('ملاحظات المتابعة والتقييم')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات خاصة بالحالة')
                            ->rows(3)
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
                    ->copyable(),

                Tables\Columns\TextColumn::make('full_name')
                    ->label('الاسم واللقب')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('family.name')
                    ->label('العائلة')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('gender')
                    ->label('الجنس')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'male' => 'ذكر',
                        'female' => 'أنثى',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === 'male' ? 'info' : 'warning'),

                Tables\Columns\TextColumn::make('birth_date')
                    ->label('تاريخ الميلاد')
                    ->date('Y-m-d')
                    ->description(fn (Orphan $record): string => $record->age ? "{$record->age} سنة" : '')
                    ->sortable(),

                Tables\Columns\TextColumn::make('academic_level')
                    ->label('المستوى الدراسي')
                    ->searchable(),

                Tables\Columns\IconColumn::make('is_sponsored')
                    ->label('الكفالة')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-x-mark')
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
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('gender')
                    ->label('الجنس')
                    ->options([
                        'male' => 'ذكور',
                        'female' => 'إناث',
                    ]),

                Tables\Filters\TernaryFilter::make('is_sponsored')
                    ->label('حالة الكفالة')
                    ->placeholder('الكل')
                    ->trueLabel('مكفولين')
                    ->falseLabel('غير مكفولين'),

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
                        $familyName = $record->family ? $record->family->name : 'غير محدد';
                        $guardianName = $record->guardian ? $record->guardian->full_name : 'غير محدد';
                        $html = "
                            <div style='font-family: dejavusans; direction: rtl; text-align: right; padding: 20px;'>
                                <div style='text-align: center; border-bottom: 2px solid #047857; padding-bottom: 12px; margin-bottom: 18px;'>
                                    <h2 style='color: #047857; margin: 0;'>الجمهورية الجزائرية الديمقراطية الشعبية</h2>
                                    <h3 style='color: #1f2937; margin: 5px 0;'>جمعية كافل اليتيم الخيرية</h3>
                                    <p style='color: #6b7280; font-size: 11px; margin: 0;'>بطاقة تعريف ومتابعة يتيم رسمية</p>
                                </div>
                                <table style='width: 100%; border-collapse: collapse;' border='1' cellpadding='7'>
                                    <tr><th style='background-color: #f9fafb; text-align: right; width: 30%;'>الرقم المرجعي</th><td><strong>{$record->reference_number}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>الاسم واللقب</th><td><strong>{$record->full_name}</strong></td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>الجنس</th><td>" . ($record->gender === 'male' ? 'ذكر' : 'أنثى') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>تاريخ الميلاد</th><td>{$record->birth_date->format('Y-m-d')} ({$record->age} سنة)</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>العائلة</th><td>{$familyName}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>الولي القانوني</th><td>{$guardianName}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>المستوى الدراسي والمؤسسة</th><td>{$record->academic_level} - {$record->school_name}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>الحالة الصحية</th><td>{$record->health_status}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>مقاسات اللباس والحذاء</th><td>لباس: {$record->clothes_size} | حذاء: {$record->shoe_size}</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>حالة الكفالة</th><td>" . ($record->is_sponsored ? 'مكفول ومسجل' : 'في انتظار كفيل') . "</td></tr>
                                    <tr><th style='background-color: #f9fafb; text-align: right;'>ملاحظات</th><td>{$record->notes}</td></tr>
                                </table>
                                <div style='margin-top: 35px; text-align: left;'>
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

    public static function getRelations(): array
    {
        return [
            \App\Filament\RelationManagers\DocumentsRelationManager::class,
        ];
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
