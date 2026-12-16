<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Derived values, recomputed after every import (`exoatlas:derive`).
 * Rules: docs/science.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exoplanets', function (Blueprint $table) {
            $table->string('planet_class')->nullable()->index();
            $table->string('planet_class_basis')->nullable();
            $table->boolean('planet_class_is_estimate')->default(false);
            $table->string('temperature_band')->nullable()->index();
            $table->boolean('temperature_band_is_estimate')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('exoplanets', function (Blueprint $table) {
            $table->dropColumn([
                'planet_class',
                'planet_class_basis',
                'planet_class_is_estimate',
                'temperature_band',
                'temperature_band_is_estimate',
            ]);
        });
    }
};
