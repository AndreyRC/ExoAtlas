<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Derived habitable zone status, recomputed after every import
 * (`exoatlas:derive`). Rules: docs/science.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exoplanets', function (Blueprint $table) {
            $table->string('habitable_zone_status')->nullable()->index();
            $table->boolean('habitable_zone_status_is_estimate')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('exoplanets', function (Blueprint $table) {
            $table->dropColumn(['habitable_zone_status', 'habitable_zone_status_is_estimate']);
        });
    }
};
