<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DonorResource\Pages;
use App\Models\Donor;
use App\Models\Setting;
use App\Services\ReferenceNumberService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DonorResource extends Resource
{
    protected static ?string $model = Donor::class;

    protected static ?string $navigationIcon = 'heroicon-o-user';

    protected static ?string $navigationLabel = 'سجل المتبرعين';

    protected static ?string $modelLabel = 'متبرع';

    protected static ?string $pluralModelLabel = 'قائمة المتبرعين';

    protected static ?string $navigationGroup = 'إدارة المداخيل والتبرعات';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('donors', 'donations');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات المتبرع')
                    ->schema([
                        Forms\Components\TextInput::make('donor_code')
                            ->label('رمز المتبرع')
                            ->default(fn () => ReferenceNumberService::donorCode())
                            ->required()
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('type')
                            ->label('الصفة')
                            ->options([
                                'individual' => 'شخص طبيعي',
                                'organization' => 'مؤسسة / جمعية / جهة مانحة',
                                'anonymous' => 'فاعل خير (مجهول الهوية)',
                            ])
                            ->default('individual')
                            ->reactive()
                            ->required(),

                        Forms\Components\TextInput::make('name')
                            ->label('الاسم واللقب / اسم الجهة')
                            ->default(fn (Forms\Get $get) => $get('type') === 'anonymous' ? 'فاعل خير' : '')
                            ->required(),

                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف')
                            ->tel(),

                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني')
                            ->email(),

                        Forms\Components\TextInput::make('address')
                            ->label('العنوان'),

                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات خاصة')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('donor_code')
                    ->label('الرمز')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('اسم المتبرع')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('الصفة')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'individual' => 'فرد',
                        'organization' => 'مؤسسة',
                        'anonymous' => 'فاعل خير',
                        default => $state,
                    })
                    ->badge(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable(),

                Tables\Columns\TextColumn::make('donations_count')
                    ->label('عدد التبرعات')
                    ->counts('donations')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('الصفة')
                    ->options([
                        'individual' => 'أفراد',
                        'organization' => 'مؤسسات',
                        'anonymous' => 'فاعل خير',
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDonors::route('/'),
            'create' => Pages\CreateDonor::route('/create'),
            'edit' => Pages\EditDonor::route('/{record}/edit'),
        ];
    }
}
