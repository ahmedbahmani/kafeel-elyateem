<?php

namespace App\Filament\Resources\SponsorshipResource\Pages;

use App\Filament\Resources\SponsorshipResource;
use App\Helpers\Currency;
use Filament\Resources\Pages\CreateRecord;

class CreateSponsorship extends CreateRecord
{
    protected static string $resource = SponsorshipResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['commitment_amount_dzd'])) {
            $data['commitment_amount'] = Currency::toCentimes($data['commitment_amount_dzd']);
        }

        return $data;
    }
}
