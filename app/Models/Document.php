<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'title',
        'document_type',
        'file_name',
        'original_name',
        'mime_type',
        'file_size',
        'storage_path',
        'notes',
        'uploaded_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' ميغابايت';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' كيلوبايت';
        }

        return $bytes . ' بايت';
    }
}
