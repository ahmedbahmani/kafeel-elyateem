<?php

namespace App\Filament\Resources\FamilyResource\Pages;

use App\Filament\Resources\FamilyResource;
use App\Helpers\Currency;
use Filament\Resources\Pages\CreateRecord;

class CreateFamily extends CreateRecord
{
    protected static string $resource = FamilyResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['monthly_rent_dzd'])) {
            $data['monthly_rent'] = Currency::toCentimes($data['monthly_rent_dzd']);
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
                'title' => 'ملف عائلة: ' . $this->record->name,
                'document_type' => 'دفتر_عائلي',
                'file_name' => basename($attachment),
                'original_name' => basename($attachment),
                'mime_type' => $mimeType,
                'file_size' => $fileSize,
                'storage_path' => $attachment,
                'uploaded_by' => auth()->id(),
            ]);
        }
    }
}
