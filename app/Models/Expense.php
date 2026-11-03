<?php

namespace App\Models;

use App\Helpers\Currency;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Expense extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'expense_code',
        'category_id',
        'voucher_or_invoice_ref',
        'payee_name',
        'amount',
        'amount_dzd',
        'payment_method',
        'expense_date',
        'orphan_id',
        'family_id',
        'status',
        'cancellation_reason',
        'approved_by',
        'recorded_by',
        'notes',
    ];

    protected $appends = [
        'amount_dzd',
        'formatted_amount',
    ];

    protected $casts = [
        'amount' => 'integer',
        'expense_date' => 'date',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function orphan(): BelongsTo
    {
        return $this->belongsTo(Orphan::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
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
