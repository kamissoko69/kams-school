<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolFee extends Model
{
    protected $fillable = [
        'school_id',
        'educational_level_id',
        'academic_year_id',
        'label',
        'base_amount',
        'currency',
        'billing_frequency',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}