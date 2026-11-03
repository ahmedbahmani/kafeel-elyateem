<?php

namespace App\Models;

use App\Helpers\Currency;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Family extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'family_code',
        'name',
        'address',
        'city',
        'wilaya',
        'phone',
        'housing_type',
        'monthly_rent',
        'monthly_rent_dzd',
        'living_condition',
        'status',
        'notes',
    ];

    protected $appends = [
        'monthly_rent_dzd',
        'formatted_rent',
    ];

    protected $casts = [
        'monthly_rent' => 'integer',
    ];

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    public function primaryGuardian(): HasOne
    {
        return $this->hasOne(Guardian::class)->where('is_primary', true);
    }

    public function orphans(): HasMany
    {
        return $this->hasMany(Orphan::class);
    }

    public function socialAssessments(): HasMany
    {
        return $this->hasMany(SocialAssessment::class)->orderByDesc('assessment_date');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function getMonthlyRentDzdAttribute(): float
    {
        return Currency::toDzd($this->monthly_rent);
    }

    public function setMonthlyRentDzdAttribute($value): void
    {
        $this->attributes['monthly_rent'] = Currency::toCentimes($value);
    }

    public function getFormattedRentAttribute(): string
    {
        return Currency::format($this->monthly_rent);
    }
}
