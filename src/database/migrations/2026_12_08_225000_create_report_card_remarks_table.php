<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Appréciations et décisions du conseil de classe par élève et par période.
        Schema::create('report_card_remarks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_term_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('student_id');

            $table->string('conduct', 80)->nullable();
            $table->string('decision', 120)->nullable();
            $table->string('general_appreciation', 500)->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['school_id', 'academic_term_id', 'student_id'],
                'report_card_remarks_unique'
            );

            $table->foreign(
                ['academic_term_id', 'school_id'],
                'report_card_remarks_term_school_foreign'
            )->references(['id', 'school_id'])
                ->on('academic_terms')
                ->cascadeOnDelete();

            $table->foreign(
                ['class_id', 'school_id'],
                'report_card_remarks_class_school_foreign'
            )->references(['id', 'school_id'])
                ->on('school_classes')
                ->cascadeOnDelete();

            $table->foreign(
                ['student_id', 'school_id'],
                'report_card_remarks_student_school_foreign'
            )->references(['id', 'school_id'])
                ->on('students')
                ->cascadeOnDelete();

            $table->index(['school_id', 'academic_term_id', 'class_id'], 'report_card_remarks_term_class_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_card_remarks');
    }
};
