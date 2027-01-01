<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained('schools')
                ->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();
            $table->foreignId('student_fee_contract_id')
                ->nullable()
                ->constrained('student_fee_contracts')
                ->nullOnDelete();
            $table->string('invoice_number');
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('total_amount', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->enum('status', ['draft', 'sent', 'paid', 'partially_paid', 'cancelled', 'overdue'])->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'invoice_number'], 'invoices_school_number_unique');
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};