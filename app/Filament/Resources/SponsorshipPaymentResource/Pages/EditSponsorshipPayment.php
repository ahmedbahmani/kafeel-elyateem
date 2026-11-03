<?php

namespace App\Filament\Resources\SponsorshipPaymentResource\Pages;

use App\Filament\Resources\SponsorshipPaymentResource;
use App\Helpers\Currency;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSponsorshipPayment extends EditRecord
{
    protected static string $resource = SponsorshipPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['amount_dzd'] = Currency::toDzd($this->record->amount);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['amount_dzd'])) {
            $data['amount'] = Currency::toCentimes($data['amount_dzd']);
        }

        return $data;
    }
}
