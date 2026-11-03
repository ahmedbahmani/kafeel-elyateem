<?php

namespace App\Filament\Resources\FamilyResource\Pages;

use App\Filament\Resources\FamilyResource;
use App\Helpers\Currency;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFamily extends EditRecord
{
    protected static string $resource = FamilyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['monthly_rent_dzd'] = Currency::toDzd($this->record->monthly_rent);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['monthly_rent_dzd'])) {
            $data['monthly_rent'] = Currency::toCentimes($data['monthly_rent_dzd']);
        }

        return $data;
    }
}
