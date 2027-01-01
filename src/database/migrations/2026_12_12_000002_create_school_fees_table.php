<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained('schools')
                ->cascadeOnDelete();
            $table->foreignId('educational_level_id')
                ->constrained('educational_levels')
                ->cascadeOnDelete();
            $table->foreignId('academic_year_id')
                ->constrained('academic_years')
                ->cascadeOnDelete();
            $table->string('label');
            $table->decimal('base_amount', 12, 2);
            $table->string('currency', 3)->default('XOF');
            $table->enum('billing_frequency', ['annual', 'termly', 'monthly'])->default('annual');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'educational_level_id', 'academic_year_id'], 'school_fees_level_year_unique');
            $table->index(['school_id', 'is_active']);
            $table->index(['school_id', 'educational_level_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_fees');
    }
};