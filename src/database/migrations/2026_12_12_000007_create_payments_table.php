<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained('schools')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->foreignId('invoice_id')
                ->nullable()
                ->constrained('invoices')
                ->nullOnDelete();
            $table->foreignId('student_fee_contract_id')
                ->nullable()
                ->constrained('student_fee_contracts')
                ->nullOnDelete();
            $table->foreignId('fee_installment_id')
                ->nullable()
                ->constrained('fee_installments')
                ->nullOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->enum('method', [
                'cash', 'orange_money', 'moov_money', 'mtn_money',
                'bank_transfer', 'check', 'other'
            ]);
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'payment_date']);
            $table->index(['school_id', 'student_id']);
            $table->index(['school_id', 'method']);
            $table->index(['school_id', 'cancelled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};