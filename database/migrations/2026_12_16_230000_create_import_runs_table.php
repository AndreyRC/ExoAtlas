<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per NASA import (manual or scheduled), for monitoring the sync.
 * See docs/database.md (Synchronization).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            // running, succeeded or failed (App\Enums\ImportRunStatus).
            $table->string('status')->index();
            $table->timestamp('started_at')->index();
            $table->timestamp('finished_at')->nullable();

            $table->unsignedInteger('rows_read')->nullable();
            $table->unsignedInteger('systems')->nullable();
            $table->unsignedInteger('stars')->nullable();
            $table->unsignedInteger('planets')->nullable();
            $table->unsignedInteger('planets_created')->nullable();
            // Planets in the database that this run did not see (not deleted).
            $table->unsignedInteger('stale_planets')->nullable();
            $table->unsignedInteger('skipped_count')->nullable();
            $table->jsonb('skipped_rows')->nullable();
            $table->text('error')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
    }
};
