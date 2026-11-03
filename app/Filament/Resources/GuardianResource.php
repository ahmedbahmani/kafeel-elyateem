<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GuardianResource\Pages;
use App\Models\Guardian;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GuardianResource extends Resource
{
    protected static ?string $model = Guardian::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'أولياء الأمور';

    protected static ?string $modelLabel = 'ولي أمر';

    protected static ?string $pluralModelLabel = 'سجل أولياء الأمور';

    protected static ?string $navigationGroup = 'إدارة المستفيدين والعائلات';

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('guardians', 'beneficiaries');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('الارتباط العائلي')
                    ->schema([
                        Forms\Components\Select::make('family_id')
                            ->label('العائلة التابع لها')
                            ->relationship('family', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Forms\Components\Select::make('relationship_to_orphan')
                            ->label('صلة القرابة بالأيتام')
                            ->options([
                                'أم' => 'الأم',
                                'جد' => 'الجد للأب / للأم',
                                'جدة' => 'الجدة',
                                'عم' => 'العم',
                                'عمة' => 'العمة',
                                'خال' => 'الخال',
                                'خالة' => 'الخالة',
                                'أخ_أكبر' => 'أخ أكبر بالغ',
                                'أخت_كبرى' => 'أخت كبرى بالغة',
                                'آخر' => 'ولي قانوني آخر بموجب كفالة شرعية',
                            ])
                            ->default('أم')
                            ->required(),

                        Forms\Components\Toggle::make('is_primary')
                            ->label('هو الولي الرئيسي للعائلة')
                            ->default(true),
                    ])->columns(3),

                Forms\Components\Section::make('المعلومات الشخصية وجهات الاتصال')
                    ->schema([
                        Forms\Components\TextInput::make('national_id')
                            ->label('رقم التعريف الوطني / ب.ت.و')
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
                                'female' => 'أنثى',
                                'male' => 'ذكر',
                            ])
                            ->default('female')
                            ->required(),

                        Forms\Components\DatePicker::make('birth_date')
                            ->label('تاريخ الميلاد')
                            ->maxDate(now()),

                        Forms\Components\TextInput::make('phone_primary')
                            ->label('رقم الهاتف الأساسي')
                            ->tel()
                            ->required(),

                        Forms\Components\TextInput::make('phone_secondary')
                            ->label('رقم هاتف احتياطي')
                            ->tel(),
                    ])->columns(4),

                Forms\Components\Section::make('الوضع المهني والدخل')
                    ->schema([
                        Forms\Components\TextInput::make('occupation')
                            ->label('المهنة / العمل الحالي')
                            ->placeholder('ماكثة بالبيت، عامل يومي، متقاعد...'),

                        Forms\Components\TextInput::make('monthly_income_dzd')
                            ->label('الدخل الشهري التقريبي (دج)')
                            ->numeric()
                            ->default(0),

                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات خاصة')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('الاسم واللقب')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('family.name')
                    ->label('العائلة')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('relationship_to_orphan')
                    ->label('صلة القرابة')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('phone_primary')
                    ->label('الهاتف')
                    ->searchable(),

                Tables\Columns\TextColumn::make('occupation')
                    ->label('المهنة')
                    ->searchable(),

                Tables\Columns\TextColumn::make('formatted_income')
                    ->label('الدخل الشهري (دج)')
                    ->extraAttributes(['dir' => 'ltr', 'class' => 'montant-ltr']),

                Tables\Columns\IconColumn::make('is_primary')
                    ->label('ولي رئيسي')
                    ->boolean(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make()->label('تعديل'),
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
            'index' => Pages\ListGuardians::route('/'),
            'create' => Pages\CreateGuardian::route('/create'),
            'edit' => Pages\EditGuardian::route('/{record}/edit'),
        ];
    }
}
