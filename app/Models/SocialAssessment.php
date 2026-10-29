<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialAssessment extends Model
{
    use HasFactory, Auditable;

    protected $fillable = [
        'family_id',
        'evaluator_name',
        'assessment_date',
        'financial_rating',
        'housing_rating',
        'health_rating',
        'urgent_needs',
        'recommendations',
        'next_review_date',
    ];

    protected $casts = [
        'assessment_date' => 'date',
        'next_review_date' => 'date',
        'financial_rating' => 'integer',
        'housing_rating' => 'integer',
        'health_rating' => 'integer',
    ];

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }
}
