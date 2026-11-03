<?php

namespace App\Filament\Resources\SponsorshipResource\Pages;

use App\Filament\Resources\SponsorshipResource;
use App\Helpers\Currency;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSponsorship extends EditRecord
{
    protected static string $resource = SponsorshipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['commitment_amount_dzd'] = Currency::toDzd($this->record->commitment_amount);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['commitment_amount_dzd'])) {
            $data['commitment_amount'] = Currency::toCentimes($data['commitment_amount_dzd']);
        }

        return $data;
    }
}
