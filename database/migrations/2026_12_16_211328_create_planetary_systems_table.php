<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Planetary systems imported from the NASA Exoplanet Archive (pscomppars).
 * Field mapping and units: docs/database.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planetary_systems', function (Blueprint $table) {
            $table->id();

            // Natural key: NASA `hostname` (one system per host star in the MVP).
            $table->string('name')->unique();

            // NASA sy_dist, ra, dec.
            $table->double('distance_pc')->nullable()->index();
            $table->double('right_ascension_deg')->nullable();
            $table->double('declination_deg')->nullable();

            // NASA sy_snum, sy_pnum, as reported by the archive.
            $table->unsignedSmallInteger('star_count')->nullable();
            $table->unsignedSmallInteger('planet_count')->nullable();

            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planetary_systems');
    }
};
