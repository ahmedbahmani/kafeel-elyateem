<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sponsor extends Model
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'sponsor_code',
        'type',
        'name',
        'organization_name',
        'national_id_or_tax',
        'phone',
        'email',
        'address',
        'preferred_payment_method',
        'status',
        'notes',
    ];

    public function sponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class);
    }

    public function activeSponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class)->where('status', 'active');
    }

    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(SponsorshipPayment::class, Sponsorship::class);
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->type === 'organization' && $this->organization_name
            ? "{$this->organization_name} ({$this->name})"
            : $this->name;
    }
}
