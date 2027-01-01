<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class EducationalLevel extends Model
{
    protected $fillable = [
        'school_id',
        'name',
        'slug',
        'order',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function (EducationalLevel $level) {
            if (empty($level->slug)) {
                $level->slug = Str::slug($level->name) ?: 'niveau';
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'order' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function schoolFees(): HasMany
    {
        return $this->hasMany(SchoolFee::class);
    }

    public function studentFeeContracts(): HasMany
    {
        return $this->hasMany(StudentFeeContract::class);
    }
}