<?php

namespace App\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Resources\ExpenseResource;
use App\Helpers\Currency;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateExpense extends CreateRecord
{
    protected static string $resource = ExpenseResource::class;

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
