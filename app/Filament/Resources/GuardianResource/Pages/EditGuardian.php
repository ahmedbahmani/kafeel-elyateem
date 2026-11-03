<?php

namespace App\Filament\Resources\GuardianResource\Pages;

use App\Filament\Resources\GuardianResource;
use App\Helpers\Currency;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGuardian extends EditRecord
{
    protected static string $resource = GuardianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['monthly_income_dzd'] = Currency::toDzd($this->record->monthly_income);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['monthly_income_dzd'])) {
            $data['monthly_income'] = Currency::toCentimes($data['monthly_income_dzd']);
        }

        return $data;
    }
}
