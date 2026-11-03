<?php

namespace App\Filament\Resources\SponsorshipPaymentResource\Pages;

use App\Filament\Resources\SponsorshipPaymentResource;
use App\Helpers\Currency;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateSponsorshipPayment extends CreateRecord
{
    protected static string $resource = SponsorshipPaymentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['amount_dzd'])) {
            $data['amount'] = Currency::toCentimes($data['amount_dzd']);
        }

        if (empty($data['recorded_by'])) {
            $data['recorded_by'] = Auth::id();
        }

        return $data;
    }
}
