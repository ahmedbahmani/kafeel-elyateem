<?php

namespace App\Models;

use App\Helpers\Currency;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'family_id',
        'national_id',
        'first_name',
        'last_name',
        'gender',
        'relationship_to_orphan',
        'birth_date',
        'phone_primary',
        'phone_secondary',
        'occupation',
        'monthly_income',
        'monthly_income_dzd',
        'is_primary',
        'notes',
    ];

    protected $appends = [
        'monthly_income_dzd',
        'formatted_income',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_primary' => 'boolean',
        'monthly_income' => 'integer',
    ];

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function orphans(): HasMany
    {
        return $this->hasMany(Orphan::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getMonthlyIncomeDzdAttribute(): float
    {
        return Currency::toDzd($this->monthly_income);
    }

    public function setMonthlyIncomeDzdAttribute($value): void
    {
        $this->attributes['monthly_income'] = Currency::toCentimes($value);
    }

    public function getFormattedIncomeAttribute(): string
    {
        return Currency::format($this->monthly_income);
    }
}
