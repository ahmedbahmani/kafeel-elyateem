<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SponsorResource\Pages;
use App\Models\Setting;
use App\Models\Sponsor;
use App\Services\ReferenceNumberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SponsorResource extends Resource
{
    protected static ?string $model = Sponsor::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationLabel = 'سجل الكفلاء';

    protected static ?string $modelLabel = 'كفيل';

    protected static ?string $pluralModelLabel = 'قائمة الكفلاء';

    protected static ?string $navigationGroup = 'إدارة الكفلاء والكفالات';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('sponsors', 'sponsorships');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معلومات الكفيل والتعريف')
                    ->schema([
                        Forms\Components\TextInput::make('sponsor_code')
                            ->label('رمز الكفيل')
                            ->default(fn () => ReferenceNumberService::sponsorCode())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('type')
                            ->label('نوع الكفيل')
                            ->options([
                                'individual' => 'فرد / شخص طبيعي',
                                'organization' => 'مؤسسة / جمعية / شركة',
                            ])
                            ->default('individual')
                            ->reactive()
                            ->required(),

                        Forms\Components\TextInput::make('name')
                            ->label('اسم الكفيل / الممثل')
                            ->required()
                            ->maxLength(150),

                        Forms\Components\TextInput::make('organization_name')
                            ->label('اسم المؤسسة أو الشركة')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'organization')
                            ->maxLength(150),

                        Forms\Components\TextInput::make('national_id_or_tax')
                            ->label('رقم التعريف الوطني / الجبائي')
                            ->maxLength(50),

                        Forms\Components\Select::make('status')
                            ->label('حالة الكفيل')
                            ->options([
                                'active' => 'نشط (يكفل حالياً)',
                                'inactive' => 'غير نشط',
                                'paused' => 'موقف مؤقتاً',
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(3),

                Forms\Components\Section::make('معلومات الاتصال وطريقة الدفع المفضلة')
                    ->schema([
                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف')
                            ->tel()
                            ->required(),

                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني')
                            ->email(),

                        Forms\Components\TextInput::make('address')
                            ->label('العنوان')
                            ->columnSpan(2),

                        Forms\Components\Select::make('preferred_payment_method')
                            ->label('طريقة الدفع المعتادة')
                            ->options([
                                'cash' => 'نقداً في مقر الجمعية',
                                'bank_transfer' => 'تحويل بنكي',
                                'postal_check' => 'صك بريدي / حوالة بريدية',
                            ])
                            ->default('cash'),
                    ])->columns(3),

                Forms\Components\Section::make('المستندات والوثائق المرفقة (اختياري)')
                    ->schema([
                        Forms\Components\FileUpload::make('attachment_file')
                            ->label('تحميل وثيقة الكفيل (بطاقة هوية، عقد، إثبات بنكي، صور، PDF، Word)')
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

                Forms\Components\Section::make('ملاحظات إضافية')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات خاصة بالتواصل والكفالات')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sponsor_code')
                    ->label('الرمز')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('display_name')
                    ->label('الاسم / المؤسسة')
                    ->searchable(['name', 'organization_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->formatStateUsing(fn (string $state) => $state === 'individual' ? 'فرد' : 'مؤسسة')
                    ->badge()
                    ->color(fn (string $state) => $state === 'individual' ? 'info' : 'success'),

                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable(),

                Tables\Columns\TextColumn::make('active_sponsorships_count')
                    ->label('الكفالات النشطة')
                    ->counts('activeSponsorships')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'نشط',
                        'inactive' => 'غير نشط',
                        'paused' => 'موقف',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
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
                Tables\Filters\SelectFilter::make('type')
                    ->label('نوع الكفيل')
                    ->options([
                        'individual' => 'أفراد',
                        'organization' => 'مؤسسات',
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label('حالة الكفيل')
                    ->options([
                        'active' => 'نشط',
                        'inactive' => 'غير نشط',
                        'paused' => 'موقف',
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
            'index' => Pages\ListSponsors::route('/'),
            'create' => Pages\CreateSponsor::route('/create'),
            'edit' => Pages\EditSponsor::route('/{record}/edit'),
        ];
    }
}
