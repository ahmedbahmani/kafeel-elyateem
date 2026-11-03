<?php

namespace App\Filament\Resources\DonationResource\Pages;

use App\Filament\Resources\DonationResource;
use App\Helpers\Currency;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDonation extends EditRecord
{
    protected static string $resource = DonationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['amount_dzd'] = Currency::toDzd($this->record->amount);
        $data['in_kind_estimated_value_dzd'] = Currency::toDzd($this->record->in_kind_estimated_value);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['amount_dzd'])) {
            $data['amount'] = Currency::toCentimes($data['amount_dzd']);
        }

        if (isset($data['in_kind_estimated_value_dzd'])) {
            $data['in_kind_estimated_value'] = Currency::toCentimes($data['in_kind_estimated_value_dzd']);
        }

        return $data;
    }
}
