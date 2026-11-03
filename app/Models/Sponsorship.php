<?php

namespace App\Models;

use App\Helpers\Currency;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sponsorship extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'sponsorship_code',
        'sponsor_id',
        'orphan_id',
        'commitment_amount',
        'commitment_amount_dzd',
        'frequency',
        'start_date',
        'end_date',
        'status',
        'notes',
    ];

    protected $appends = [
        'commitment_amount_dzd',
        'formatted_amount',
    ];

    protected $casts = [
        'commitment_amount' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    public function orphan(): BelongsTo
    {
        return $this->belongsTo(Orphan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SponsorshipPayment::class);
    }

    public function getCommitmentAmountDzdAttribute(): float
    {
        return Currency::toDzd($this->commitment_amount);
    }

    public function setCommitmentAmountDzdAttribute($value): void
    {
        $this->attributes['commitment_amount'] = Currency::toCentimes($value);
    }

    public function getFormattedAmountAttribute(): string
    {
        return Currency::format($this->commitment_amount);
    }

    public function getTotalPaidCentimesAttribute(): int
    {
        return (int) $this->payments()->where('status', 'confirmed')->sum('amount');
    }
}
