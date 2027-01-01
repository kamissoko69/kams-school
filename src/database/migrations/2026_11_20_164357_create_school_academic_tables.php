
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Classes et niveaux de chaque établissement
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('school_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('level')->nullable();
            $table->string('academic_year');
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status')->default('active');

            $table->timestamps();

            $table->unique(
                ['id', 'school_id'],
                'school_classes_id_school_unique'
            );

            $table->unique(
                ['school_id', 'name', 'academic_year'],
                'school_classes_name_year_unique'
            );
        });

        // Dossiers des élèves
        Schema::create('students', function (Blueprint $table) {
            $table->id();

            $table->foreignId('school_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('class_id')->nullable();

            $table->string('student_number');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('place_of_birth')->nullable();
            $table->string('nationality')->default('Malienne');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('photo')->nullable();

            $table->date('enrollment_date');
            $table->string('status')->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['school_id', 'student_number'],
                'students_school_number_unique'
            );

            $table->index(['school_id', 'last_name']);

            $table->foreign(
                ['class_id', 'school_id'],
                'students_class_school_foreign'
            )->references(['id', 'school_id'])
                ->on('school_classes')
                ->restrictOnDelete();
        });

        // Parents et responsables légaux
        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();

            $table->foreignId('school_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('student_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('full_name');
            $table->string('relationship', 50)->nullable();
            $table->string('phone', 30);
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_primary')->default(false);

            $table->timestamps();

            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
        Schema::dropIfExists('students');
        Schema::dropIfExists('school_classes');
    }
};
