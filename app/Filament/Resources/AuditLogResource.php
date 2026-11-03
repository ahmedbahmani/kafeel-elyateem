<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'سجل الرقابة والتدقيق';

    protected static ?string $modelLabel = 'حركة تدقيق';

    protected static ?string $pluralModelLabel = 'سجل حركات النظام';

    protected static ?string $navigationGroup = 'الأمان والنسخ الاحتياطي';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return Setting::isMenuEnabled('audit_logs', 'security');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('التاريخ والوقت')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('المستخدم')
                    ->default('النظام')
                    ->searchable(),

                Tables\Columns\TextColumn::make('action')
                    ->label('نوع العملية')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'info',
                        'deleted', 'cancelled' => 'danger',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('model_type')
                    ->label('نوع السجل')
                    ->searchable(),

                Tables\Columns\TextColumn::make('model_id')
                    ->label('معرف السجل'),

                Tables\Columns\TextColumn::make('description')
                    ->label('البيان والتفاصيل')
                    ->limit(50),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('عنوان IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('action')
                    ->label('نوع الحركة')
                    ->options([
                        'created' => 'إنشاء (إضافة جديدة)',
                        'updated' => 'تعديل',
                        'deleted' => 'حذف',
                        'cancelled' => 'إلغاء',
                        'reversed' => 'عكس واسترداد',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()->label('تفاصيل التغيير'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }
}
