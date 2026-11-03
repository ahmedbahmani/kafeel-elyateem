<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FamilyResource\Pages;
use App\Models\Family;
use App\Models\Setting;
use App\Services\PdfService;
use App\Services\ReferenceNumberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;

class FamilyResource extends Resource
{
    protected static ?string $model = Family::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationLabel = 'ملفات العائلات';

    protected static ?string $modelLabel = 'عائلة';

    protected static ?string $pluralModelLabel = 'سجل العائلات';

    protected static ?string $navigationGroup = 'إدارة المستفيدين والعائلات';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('families', 'beneficiaries');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('البيانات الأساسية للعائلة')
                    ->schema([
                        Forms\Components\TextInput::make('family_code')
                            ->label('رمز العائلة')
                            ->default(fn () => ReferenceNumberService::familyCode())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\TextInput::make('name')
                            ->label('اسم العائلة / لقب الأسرة')
                            ->placeholder('مثال: عائلة المرحوم عمر بلحاج')
                            ->required(),

                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف للتواصل')
                            ->tel(),

                        Forms\Components\Select::make('status')
                            ->label('حالة الملف')
                            ->options([
                                'active' => 'نشطة ومستفيدة',
                                'inactive' => 'موقوفة مؤقتاً',
                                'archived' => 'مؤرشفة',
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(4),

                Forms\Components\Section::make('السكن والظروف المعيشية')
                    ->schema([
                        Forms\Components\TextInput::make('address')
                            ->label('العنوان الكامل')
                            ->required()
                            ->columnSpan(2),

                        Forms\Components\TextInput::make('city')
                            ->label('البلدية / الدائرة')
                            ->placeholder('مثال: باب الوادي'),

                        Forms\Components\TextInput::make('wilaya')
                            ->label('الولاية')
                            ->default('الجزائر'),

                        Forms\Components\Select::make('housing_type')
                            ->label('طبيعة السكن')
                            ->options([
                                'owned' => 'ملك',
                                'rented' => 'إيجار خاص',
                                'social' => 'سكن اجتماعي',
                                'family_hosted' => 'إقامة عند الأقارب',
                                'precarious' => 'سكن هش / فوضوي',
                            ])
                            ->default('rented'),

                        Forms\Components\TextInput::make('monthly_rent_dzd')
                            ->label('مبلغ الإيجار الشهري (دج)')
                            ->numeric()
                            ->default(0),

                        Forms\Components\Select::make('living_condition')
                            ->label('المستوى المعيشي')
                            ->options([
                                'very_poor' => 'معوزة جداً (أولوية قصوى)',
                                'poor' => 'معوزة',
                                'medium' => 'متوسطة',
                                'stable' => 'مستقرة نسبياً',
                            ])
                            ->default('poor')
                            ->required(),
                    ])->columns(4),

                Forms\Components\Section::make('المستندات والوثائق المرفقة (اختياري)')
                    ->schema([
                        Forms\Components\FileUpload::make('attachment_file')
                            ->label('تحميل وثيقة أو ملف عائلي (دفتر عائلي، تقرير اجتماعي، صور، PDF، Word)')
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
                            ->helperText('يمكنك إرفاق ملف مباشرة هنا عند التسجيل، أو إدارة كافة الوثائق لاحقاً من جدول الوثائق المرفقة أسفل الصفحة'),
                    ]),

                Forms\Components\Section::make('ملاحظات والوضع العام')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات المنسق الاجتماعي')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('family_code')
                    ->label('الرمز')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('اسم العائلة')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable(),

                Tables\Columns\TextColumn::make('city')
                    ->label('البلدية / الولاية')
                    ->formatStateUsing(fn (Family $record) => "{$record->city} ({$record->wilaya})"),

                Tables\Columns\TextColumn::make('living_condition')
                    ->label('الوضعية')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'very_poor' => 'معوزة جداً',
                        'poor' => 'معوزة',
                        'medium' => 'متوسطة',
                        'stable' => 'مستقرة',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'very_poor' => 'danger',
                        'poor' => 'warning',
                        'medium' => 'info',
                        default => 'success',
                    }),

                Tables\Columns\TextColumn::make('orphans_count')
                    ->label('عدد الأيتام')
                    ->counts('orphans')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'نشطة',
                        'inactive' => 'موقوفة',
                        'archived' => 'مؤرشفة',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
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
                Tables\Filters\SelectFilter::make('living_condition')
                    ->label('المستوى المعيشي')
                    ->options([
                        'very_poor' => 'معوزة جداً',
                        'poor' => 'معوزة',
                        'medium' => 'متوسطة',
                        'stable' => 'مستقرة',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الملف')
                    ->options([
                        'active' => 'نشطة',
                        'inactive' => 'موقوفة',
                        'archived' => 'مؤرشفة',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),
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
            'index' => Pages\ListFamilies::route('/'),
            'create' => Pages\CreateFamily::route('/create'),
            'edit' => Pages\EditFamily::route('/{record}/edit'),
        ];
    }
}
