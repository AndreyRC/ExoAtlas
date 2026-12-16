<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Host stars imported from the NASA Exoplanet Archive (pscomppars).
 * Field mapping and units: docs/database.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planetary_system_id')->constrained()->cascadeOnDelete();

            // Natural key: NASA `hostname`.
            $table->string('name')->unique();

            // Catalogue identifiers (none is unique; most are often missing).
            $table->string('hd_name')->nullable();
            $table->string('hip_name')->nullable();
            $table->string('tic_id')->nullable();
            $table->string('gaia_dr3_id')->nullable()->index();

            // NASA st_* parameters.
            $table->string('spectral_type')->nullable();
            $table->double('effective_temperature_k')->nullable();
            $table->double('radius_solar')->nullable();
            $table->double('mass_solar')->nullable();
            $table->double('metallicity_dex')->nullable();
            $table->string('metallicity_ratio')->nullable();
            $table->double('luminosity_log_solar')->nullable();
            $table->double('surface_gravity_log_cgs')->nullable();
            $table->double('age_gyr')->nullable();

            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stars');
    }
};
