<?php

namespace App\Models;

use App\Helpers\Currency;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Donation extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'donation_code',
        'receipt_number',
        'donor_id',
        'donation_type',
        'amount',
        'amount_dzd',
        'in_kind_description',
        'in_kind_quantity',
        'in_kind_unit',
        'in_kind_estimated_value',
        'in_kind_estimated_value_dzd',
        'fund_type',
        'purpose_category',
        'donation_date',
        'payment_method',
        'bank_reference',
        'status',
        'cancellation_reason',
        'recorded_by',
        'notes',
    ];

    protected $appends = [
        'amount_dzd',
        'in_kind_estimated_value_dzd',
        'formatted_amount',
    ];

    protected $casts = [
        'amount' => 'integer',
        'in_kind_estimated_value' => 'integer',
        'in_kind_quantity' => 'integer',
        'donation_date' => 'date',
    ];

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(DonationAllocation::class);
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

    public function getInKindEstimatedValueDzdAttribute(): float
    {
        return Currency::toDzd($this->in_kind_estimated_value);
    }

    public function setInKindEstimatedValueDzdAttribute($value): void
    {
        $this->attributes['in_kind_estimated_value'] = Currency::toCentimes($value);
    }

    public function getFormattedAmountAttribute(): string
    {
        if ($this->donation_type === 'in_kind') {
            return "عيني ({$this->in_kind_quantity} {$this->in_kind_unit})";
        }

        return Currency::format($this->amount);
    }
}
