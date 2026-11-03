<?php

namespace App\Filament\Widgets;

use App\Models\Donation;
use App\Models\Setting;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestDonationsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Setting::isMenuEnabled('donations', 'donations');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('آخر وصولات التبرعات المقبوضة')
            ->query(Donation::latest()->limit(5))
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('receipt_number')->label('رقم الوصل'),
                Tables\Columns\TextColumn::make('donor.name')->label('المتبرع')->default('فاعل خير'),
                Tables\Columns\TextColumn::make('formatted_amount')->label('المبلغ / القيمة (دج)')->extraAttributes(['dir' => 'ltr', 'class' => 'montant-ltr'])->weight('bold'),
                Tables\Columns\TextColumn::make('purpose_category')->label('وجهة التبرع')->badge(),
                Tables\Columns\TextColumn::make('donation_date')->label('تاريخ الاستلام')->date('Y-m-d'),
                Tables\Columns\TextColumn::make('status')->label('الحالة')->badge(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('تفاصيل الوصل')
                    ->url(fn (Donation $record): string => route('filament.admin.resources.donations.edit', $record)),
            ]);
    }
}
