<?php

namespace App\Models;

use App\Helpers\Currency;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SponsorshipPayment extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'payment_code',
        'sponsorship_id',
        'receipt_number',
        'payment_date',
        'amount',
        'amount_dzd',
        'payment_method',
        'transaction_reference',
        'status',
        'cancellation_reason',
        'recorded_by',
        'notes',
    ];

    protected $appends = [
        'amount_dzd',
        'formatted_amount',
    ];

    protected $casts = [
        'amount' => 'integer',
        'payment_date' => 'date',
    ];

    public function sponsorship(): BelongsTo
    {
        return $this->belongsTo(Sponsorship::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function getAmountDzdAttribute(): float
    {
        return Currency::toDzd($this->amount);
    }

    public function setAmountDzdAttribute($value): void
    {
        $this->attributes['amount'] = Currency::toCentimes($value);
    }

    public function getFormattedAmountAttribute(): string
    {
        return Currency::format($this->amount);
    }
}
