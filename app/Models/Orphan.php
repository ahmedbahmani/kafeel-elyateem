<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Orphan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'reference_number',
        'first_name',
        'last_name',
        'gender',
        'birth_date',
        'academic_level',
        'health_status',
        'is_sponsored',
        'status',
        'notes',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_sponsored' => 'boolean',
    ];

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? $this->birth_date->age : null;
    }
}
