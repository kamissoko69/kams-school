<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Garantit l'intégrité des affectations enseignant-école.
        Schema::table('employees', function (Blueprint $table) {
            $table->unique(
                ['id', 'school_id'],
                'employees_id_school_unique'
            );
        });

        // Catalogue des matières de chaque établissement.
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained('schools')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['id', 'school_id'],
                'subjects_id_school_unique'
            );

            $table->unique(
                ['school_id', 'name'],
                'subjects_school_name_unique'
            );

            $table->index(['school_id', 'status']);
        });

        // Association entre une matière et une classe.
        // Coefficient et heures peuvent varier selon la classe.
        Schema::create('class_subjects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');

            $table->decimal('coefficient', 5, 2)->default(1.00);
            $table->unsignedTinyInteger('weekly_hours')->default(1);
            $table->string('status')->default('active');

            $table->timestamps();

            $table->unique(
                ['id', 'school_id'],
                'class_subjects_id_school_unique'
            );

            $table->unique(
                ['school_id', 'class_id', 'subject_id'],
                'class_subjects_assignment_unique'
            );

            $table->foreign(
                ['class_id', 'school_id'],
                'class_subjects_class_school_foreign'
            )->references(['id', 'school_id'])
                ->on('school_classes')
                ->cascadeOnDelete();

            $table->foreign(
                ['subject_id', 'school_id'],
                'class_subjects_subject_school_foreign'
            )->references(['id', 'school_id'])
                ->on('subjects')
                ->cascadeOnDelete();

            $table->index(['school_id', 'status']);
        });

        // Affectation d'un ou plusieurs enseignants
        // à une matière dans une classe.
        Schema::create('subject_teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('employee_id');

            $table->timestamps();

            $table->unique(
                ['school_id', 'class_subject_id', 'employee_id'],
                'subject_teacher_assignment_unique'
            );

            $table->foreign(
                ['class_subject_id', 'school_id'],
                'subject_teacher_class_subject_school_foreign'
            )->references(['id', 'school_id'])
                ->on('class_subjects')
                ->cascadeOnDelete();

            $table->foreign(
                ['employee_id', 'school_id'],
                'subject_teacher_employee_school_foreign'
            )->references(['id', 'school_id'])
                ->on('employees')
                ->cascadeOnDelete();

            $table->index(['school_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_teacher_assignments');
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('subjects');

        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique('employees_id_school_unique');
        });
    }
};
