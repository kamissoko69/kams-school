<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Évaluations (devoirs, interrogations, compositions/examens) par période, classe et matière.
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_term_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('class_subject_id');

            $table->string('title', 150);
            $table->string('type', 30)->default('homework');
            $table->date('assessment_date');
            $table->decimal('max_score', 5, 2)->default(20.00);
            $table->decimal('weight', 5, 2)->default(1.00);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['id', 'school_id'], 'assessments_id_school_unique');

            $table->foreign(
                ['academic_term_id', 'school_id'],
                'assessments_term_school_foreign'
            )->references(['id', 'school_id'])
                ->on('academic_terms')
                ->restrictOnDelete();

            $table->foreign(
                ['class_id', 'school_id'],
                'assessments_class_school_foreign'
            )->references(['id', 'school_id'])
                ->on('school_classes')
                ->cascadeOnDelete();

            $table->foreign(
                ['class_subject_id', 'school_id'],
                'assessments_class_subject_school_foreign'
            )->references(['id', 'school_id'])
                ->on('class_subjects')
                ->cascadeOnDelete();

            $table->index(
                ['school_id', 'academic_term_id', 'class_id'],
                'assessments_term_class_idx'
            );
            $table->index(
                ['school_id', 'class_subject_id'],
                'assessments_class_subject_idx'
            );
        });

        // Notes des élèves par évaluation.
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('student_id');

            $table->decimal('score', 6, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->string('appreciation', 255)->nullable();
            $table->foreignId('graded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['school_id', 'assessment_id', 'student_id'],
                'grades_unique'
            );

            $table->foreign(
                ['assessment_id', 'school_id'],
                'grades_assessment_school_foreign'
            )->references(['id', 'school_id'])
                ->on('assessments')
                ->cascadeOnDelete();

            $table->foreign(
                ['student_id', 'school_id'],
                'grades_student_school_foreign'
            )->references(['id', 'school_id'])
                ->on('students')
                ->cascadeOnDelete();

            $table->index(['school_id', 'student_id'], 'grades_student_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
        Schema::dropIfExists('assessments');
    }
};
