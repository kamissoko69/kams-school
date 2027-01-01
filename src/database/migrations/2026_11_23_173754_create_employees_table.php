<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            // Établissement propriétaire
            $table->foreignId('school_id')
                ->constrained('schools')
                ->cascadeOnDelete();

            // Identification professionnelle
            $table->string('employee_number', 50);

            // Informations personnelles
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('gender', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('place_of_birth', 150)->nullable();
            $table->string('nationality', 100)->nullable();

            // Coordonnées
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();

            // Informations professionnelles
            $table->string('employee_type', 30);
            $table->string('position', 150)->nullable();
            $table->string('specialty', 150)->nullable();
            $table->date('hire_date')->nullable();

            // Photo et statut
            $table->string('photo')->nullable();
            $table->string('status', 20)->default('active');

            $table->timestamps();
            $table->softDeletes();

            // Matricule unique dans chaque établissement
            $table->unique(
                ['school_id', 'employee_number'],
                'employees_school_number_unique'
            );

            $table->index(['school_id', 'employee_type']);
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'last_name', 'first_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
