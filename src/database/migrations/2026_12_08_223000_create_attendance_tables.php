<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Garantit l'intégrité des clés étrangères composites vers students.
        Schema::table('students', function (Blueprint $table) {
            $table->unique(['id', 'school_id'], 'students_id_school_unique');
        });

        // Présences et absences des élèves (journalières ou liées à un créneau).
        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('timetable_entry_id')->nullable();

            $table->date('attendance_date');
            $table->string('session_key', 40)->default('daily');
            $table->string('status', 20)->default('present');
            $table->unsignedSmallInteger('minutes_late')->nullable();
            $table->string('reason', 255)->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['school_id', 'student_id', 'attendance_date', 'session_key'],
                'student_attendance_unique'
            );

            $table->foreign(
                ['class_id', 'school_id'],
                'student_attendance_class_school_foreign'
            )->references(['id', 'school_id'])
                ->on('school_classes')
                ->cascadeOnDelete();

            $table->foreign(
                ['student_id', 'school_id'],
                'student_attendance_student_school_foreign'
            )->references(['id', 'school_id'])
                ->on('students')
                ->cascadeOnDelete();

            $table->index(
                ['school_id', 'class_id', 'attendance_date'],
                'student_attendance_class_date_idx'
            );
            $table->index(
                ['school_id', 'attendance_date', 'status'],
                'student_attendance_status_idx'
            );
            $table->index('timetable_entry_id');
        });

        // Présences et absences des enseignants et du personnel.
        Schema::create('employee_attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('employee_id');

            $table->date('attendance_date');
            $table->string('status', 20)->default('present');
            $table->time('check_in_at')->nullable();
            $table->time('check_out_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['school_id', 'employee_id', 'attendance_date'],
                'employee_attendance_unique'
            );

            $table->foreign(
                ['employee_id', 'school_id'],
                'employee_attendance_employee_school_foreign'
            )->references(['id', 'school_id'])
                ->on('employees')
                ->cascadeOnDelete();

            $table->index(
                ['school_id', 'attendance_date', 'status'],
                'employee_attendance_date_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_attendances');
        Schema::dropIfExists('student_attendances');

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_id_school_unique');
        });
    }
};
