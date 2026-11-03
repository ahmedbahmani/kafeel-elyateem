<?php

namespace App\Filament\Resources\FamilyResource\Pages;

use App\Filament\Resources\FamilyResource;
use App\Helpers\Currency;
use Filament\Resources\Pages\CreateRecord;

class CreateFamily extends CreateRecord
{
    protected static string $resource = FamilyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['monthly_rent_dzd'])) {
            $data['monthly_rent'] = Currency::toCentimes($data['monthly_rent_dzd']);
        }

        return $data;
    }
}
