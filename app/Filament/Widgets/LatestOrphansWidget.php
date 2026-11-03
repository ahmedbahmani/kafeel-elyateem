<?php

namespace App\Filament\Widgets;

use App\Models\Orphan;
use App\Models\Setting;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestOrphansWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Setting::isMenuEnabled('orphans', 'beneficiaries');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('آخر الأيتام المسجلين في الجمعية')
            ->query(Orphan::latest()->limit(5))
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('reference_number')->label('الرقم المرجعي'),
                Tables\Columns\TextColumn::make('full_name')->label('الاسم واللقب'),
                Tables\Columns\TextColumn::make('family.name')->label('العائلة'),
                Tables\Columns\TextColumn::make('birth_date')->label('تاريخ الميلاد')->date('Y-m-d'),
                Tables\Columns\IconColumn::make('is_sponsored')->label('الكفالة')->boolean(),
                Tables\Columns\TextColumn::make('status')->label('الحالة')->badge(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('عرض الملف')
                    ->url(fn (Orphan $record): string => route('filament.admin.resources.orphans.edit', $record)),
            ]);
    }
}
