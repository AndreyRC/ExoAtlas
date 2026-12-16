<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Confirmed exoplanets imported from the NASA Exoplanet Archive (pscomppars).
 * Field mapping and units: docs/database.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exoplanets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('planetary_system_id')->index();
            $table->foreignId('star_id')->index();

            // Natural key: NASA `pl_name`.
            $table->string('name')->unique();
            $table->string('letter')->nullable();

            // Radius (pl_rade) and how it was obtained.
            $table->double('radius_earth')->nullable()->index();
            $table->boolean('radius_is_calculated')->default(false);
            $table->smallInteger('radius_limit')->nullable(); // NASA: 0 value, 1 upper limit, -1 lower limit

            // "Best mass" (pl_bmasse) and its kind (pl_bmassprov), see App\Enums\MassKind.
            $table->double('mass_earth')->nullable()->index();
            $table->string('mass_kind')->nullable();
            $table->smallInteger('mass_limit')->nullable();

            $table->double('density_g_cm3')->nullable();
            $table->double('equilibrium_temperature_k')->nullable()->index();
            $table->boolean('equilibrium_temperature_is_calculated')->default(false);
            $table->double('insolation_flux_earth')->nullable();

            // Orbit.
            $table->double('orbital_period_days')->nullable()->index();
            $table->double('semi_major_axis_au')->nullable();
            $table->double('eccentricity')->nullable();
            $table->double('inclination_deg')->nullable();

            // Discovery.
            $table->string('discovery_method')->nullable()->index();
            $table->smallInteger('discovery_year')->nullable()->index();
            $table->string('discovery_facility')->nullable();
            $table->string('discovery_publication_month', 7)->nullable(); // YYYY-MM

            // Detection methods and flags.
            $table->boolean('transit_detected')->default(false);
            $table->boolean('radial_velocity_detected')->default(false);
            $table->boolean('imaging_detected')->default(false);
            $table->boolean('astrometry_detected')->default(false);
            $table->boolean('is_controversial')->default(false);

            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->foreign('planetary_system_id')->references('id')->on('planetary_systems')->cascadeOnDelete();

            // The planet's star must belong to the planet's system.
            $table->foreign(['star_id', 'planetary_system_id'])
                ->references(['id', 'planetary_system_id'])
                ->on('stars')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exoplanets');
    }
};
