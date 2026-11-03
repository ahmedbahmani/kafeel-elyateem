<?php

namespace App\Filament\Resources\DonationResource\Pages;

use App\Filament\Resources\DonationResource;
use App\Helpers\Currency;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateDonation extends CreateRecord
{
    protected static string $resource = DonationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['amount_dzd'])) {
            $data['amount'] = Currency::toCentimes($data['amount_dzd']);
        }

        if (isset($data['in_kind_estimated_value_dzd'])) {
            $data['in_kind_estimated_value'] = Currency::toCentimes($data['in_kind_estimated_value_dzd']);
        }

        if (empty($data['recorded_by'])) {
            $data['recorded_by'] = Auth::id();
        }

        return $data;
    }
}
