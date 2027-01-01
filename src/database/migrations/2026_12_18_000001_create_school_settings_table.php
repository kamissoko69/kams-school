<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('key', 100);
            $table->string('label', 150);
            $table->string('group', 50)->default('general');
            $table->string('type', 30)->default('string');
            $table->text('value')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'key']);
            $table->unique(['id', 'school_id']);
            $table->index(['school_id', 'group']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
