<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            $table->foreignId('educational_level_id')
                ->nullable()
                ->constrained('educational_levels')
                ->nullOnDelete();
            $table->index(['school_id', 'educational_level_id']);
        });
    }

    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'educational_level_id']);
            $table->dropConstrainedForeignId('educational_level_id');
        });
    }
};