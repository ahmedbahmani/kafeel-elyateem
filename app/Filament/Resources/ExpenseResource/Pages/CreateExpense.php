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

    protected function afterCreate(): void
    {
        $attachment = $this->data['attachment_file'] ?? null;
        if ($attachment) {
            $fullPath = storage_path('app/' . $attachment);
            $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;
            $mimeType = file_exists($fullPath) ? (mime_content_type($fullPath) ?: 'application/octet-stream') : 'application/octet-stream';

            $this->record->documents()->create([
                'title' => 'فاتورة / وصل سند صرف: ' . $this->record->expense_code,
                'document_type' => 'فاتورة_وصل',
                'file_name' => basename($attachment),
                'original_name' => basename($attachment),
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'storage_path' => $attachment,
                'uploaded_by' => Auth::id(),
            ]);
        }
    }
}
