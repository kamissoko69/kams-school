<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use SoftDeletes;

    public const METHODS = [
        'cash'          => 'Espèces',
        'orange_money'  => 'Orange Money',
        'moov_money'    => 'Moov Money',
        'mtn_money'     => 'MTN Mobile Money',
        'bank_transfer' => 'Virement bancaire',
        'check'         => 'Chèque',
        'other'         => 'Autre',
    ];

    protected $fillable = [
        'school_id',
        'student_id',
        'invoice_id',
        'student_fee_contract_id',
        'fee_installment_id',
        'payment_date',
        'amount',
        'method',
        'reference',
        'recorded_by',
        'notes',
        'cancelled_at',
        'cancellation_reason',
        'cancelled_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'cancelled_at' => 'datetime',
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

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function studentFeeContract(): BelongsTo
    {
        return $this->belongsTo(StudentFeeContract::class);
    }

    public function feeInstallment(): BelongsTo
    {
        return $this->belongsTo(FeeInstallment::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(PaymentReceipt::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class);
    }

    public function annulations(): HasMany
    {
        return $this->hasMany(PaymentAnnulation::class);
    }

    public function getIsCancelledAttribute(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }
}