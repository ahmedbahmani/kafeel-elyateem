<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Donor extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'donor_code',
        'type',
        'name',
        'phone',
        'email',
        'address',
        'notes',
    ];

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }
}
