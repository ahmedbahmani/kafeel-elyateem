<?php

namespace App\Filament\Resources\SponsorshipPaymentResource\Pages;

use App\Filament\Resources\SponsorshipPaymentResource;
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
}
