<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index stars by system, and expose (id, planetary_system_id) as a key so
 * exoplanets can reference a star and its system together. PostgreSQL
 * does not index foreign keys automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stars', function (Blueprint $table) {
            $table->index('planetary_system_id');
            $table->unique(['id', 'planetary_system_id']);
        });
    }

    public function down(): void
    {
        Schema::table('stars', function (Blueprint $table) {
            $table->dropUnique(['id', 'planetary_system_id']);
            $table->dropIndex(['planetary_system_id']);
        });
    }
};
