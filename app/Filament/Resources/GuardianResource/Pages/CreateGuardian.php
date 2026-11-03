<?php

namespace App\Filament\Resources\GuardianResource\Pages;

use App\Filament\Resources\GuardianResource;
use App\Helpers\Currency;
use Filament\Resources\Pages\CreateRecord;

class CreateGuardian extends CreateRecord
{
    protected static string $resource = GuardianResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['monthly_income_dzd'])) {
            $data['monthly_income'] = Currency::toCentimes($data['monthly_income_dzd']);
        }

        return $data;
    }
}
