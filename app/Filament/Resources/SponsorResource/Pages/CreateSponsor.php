<?php

namespace App\Filament\Resources\SponsorResource\Pages;

use App\Filament\Resources\SponsorResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateSponsor extends CreateRecord
{
    protected static string $resource = SponsorResource::class;

    protected function afterCreate(): void
    {
        $attachment = $this->data['attachment_file'] ?? null;
        if ($attachment) {
            $fullPath = storage_path('app/' . $attachment);
            $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;
            $mimeType = file_exists($fullPath) ? (mime_content_type($fullPath) ?: 'application/octet-stream') : 'application/octet-stream';

            $this->record->documents()->create([
                'title' => 'ملف كفيل: ' . $this->record->display_name,
                'document_type' => 'بطاقة_هوية',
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
