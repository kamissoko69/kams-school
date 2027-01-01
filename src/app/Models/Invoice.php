<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'school_id',
        'student_id',
        'student_fee_contract_id',
        'invoice_number',
        'issue_date',
        'due_date',
        'total_amount',
        'amount_paid',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'issue_date' => 'date',
            'due_date' => 'date',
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

    public function studentFeeContract(): BelongsTo
    {
        return $this->belongsTo(StudentFeeContract::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function receipts(): HasManyThrough
    {
        return $this->hasManyThrough(PaymentReceipt::class, Payment::class);
    }

    public function getBalanceAttribute(): float
    {
        $paid = $this->payments()
            ->whereNull('cancelled_at')
            ->sum('amount');

        return (float) max(0, (float) $this->total_amount - (float) $paid);
    }
}