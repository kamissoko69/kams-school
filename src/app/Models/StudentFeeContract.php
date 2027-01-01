<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFeeContract extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'school_id',
        'student_id',
        'educational_level_id',
        'academic_year_id',
        'base_amount',
        'discount_amount',
        'discount_type',
        'custom_amount',
        'additional_fees_total',
        'total_amount',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'custom_amount' => 'decimal:2',
            'additional_fees_total' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function educationalLevel(): BelongsTo
    {
        return $this->belongsTo(EducationalLevel::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(FeeInstallment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function additionalFees(): HasMany
    {
        return $this->hasMany(StudentAdditionalFee::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function getBalanceAttribute(): float
    {
        $paid = $this->payments()
            ->whereNull('cancelled_at')
            ->sum('amount');

        return (float) max(0, (float) $this->total_amount - (float) $paid);
    }

    public function getIsFullyPaidAttribute(): bool
    {
        return $this->balance <= 0;
    }
}