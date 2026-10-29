<?php

namespace App\Models;

use App\Helpers\Currency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'donation_id',
        'purpose',
        'amount',
        'notes',
    ];

    protected $casts = [
        'amount' => 'integer',
    ];

    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    public function getAmountDzdAttribute(): float
    {
        return Currency::toDzd($this->amount);
    }

    public function setAmountDzdAttribute($value): void
    {
        $this->attributes['amount'] = Currency::toCentimes($value);
    }
}
