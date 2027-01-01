<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Années scolaires par établissement.
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();

            $table->foreignId('school_id')
                ->constrained('schools')
                ->cascadeOnDelete();

            $table->string('name', 20);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->boolean('is_current')->default(false);
            $table->string('status', 20)->default('active');

            $table->timestamps();

            $table->unique(['id', 'school_id'], 'academic_years_id_school_unique');
            $table->unique(['school_id', 'name'], 'academic_years_school_name_unique');
            $table->index(['school_id', 'is_current']);
        });

        // Périodes (trimestres ou semestres) rattachées à une année scolaire.
        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');

            $table->string('name', 100);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->date('starts_at');
            $table->date('ends_at');
            $table->boolean('is_current')->default(false);

            $table->timestamps();

            $table->unique(['id', 'school_id'], 'academic_terms_id_school_unique');
            $table->unique(
                ['school_id', 'academic_year_id', 'name'],
                'academic_terms_year_name_unique'
            );

            $table->foreign(
                ['academic_year_id', 'school_id'],
                'academic_terms_year_school_foreign'
            )->references(['id', 'school_id'])
                ->on('academic_years')
                ->cascadeOnDelete();

            $table->index(['school_id', 'academic_year_id', 'sort_order'], 'academic_terms_order_idx');
        });

        // Créneaux hebdomadaires d'emploi du temps.
        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('employee_id')->nullable();

            // 1 = Lundi ... 6 = Samedi
            $table->unsignedTinyInteger('day_of_week');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('room', 80)->nullable();
            $table->string('notes', 255)->nullable();
            $table->string('status', 20)->default('active');

            $table->timestamps();

            $table->unique(['id', 'school_id'], 'timetable_entries_id_school_unique');

            $table->foreign(
                ['class_id', 'school_id'],
                'timetable_class_school_foreign'
            )->references(['id', 'school_id'])
                ->on('school_classes')
                ->cascadeOnDelete();

            $table->foreign(
                ['class_subject_id', 'school_id'],
                'timetable_class_subject_school_foreign'
            )->references(['id', 'school_id'])
                ->on('class_subjects')
                ->cascadeOnDelete();

            $table->foreign(
                ['employee_id', 'school_id'],
                'timetable_employee_school_foreign'
            )->references(['id', 'school_id'])
                ->on('employees')
                ->restrictOnDelete();

            $table->index(
                ['school_id', 'class_id', 'day_of_week', 'starts_at'],
                'timetable_class_slot_idx'
            );
            $table->index(
                ['school_id', 'employee_id', 'day_of_week', 'starts_at'],
                'timetable_employee_slot_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('academic_years');
    }
};
